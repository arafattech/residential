<?php

namespace App\Filament\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/** The date range chosen at the top right of the dashboard, and helpers every dashboard widget shares. */
class DashboardRange
{
    public const PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last_7' => 'Last 7 days',
        'last_30' => 'Last 30 days',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'this_quarter' => 'This quarter',
        'this_year' => 'This year',
        'all' => 'All time',
        'custom' => 'Custom range',
    ];

    /**
     * @param  array<string, mixed>|null  $f  the dashboard filters ("range", "from", "to")
     * @return array{from: Carbon, to: Carbon, prev_from: ?Carbon, prev_to: ?Carbon, label: string, key: string}
     */
    public static function resolve(?array $f): array
    {
        $key = $f['range'] ?? 'last_30';
        $now = now();
        [$from, $to] = match ($key) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'last_7' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_quarter' => [$now->copy()->startOfQuarter(), $now->copy()->endOfDay()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            'all' => [Carbon::create(2000, 1, 1)->startOfDay(), $now->copy()->endOfDay()],
            'custom' => [
                self::date($f['from'] ?? null)?->startOfDay() ?? $now->copy()->subDays(29)->startOfDay(),
                self::date($f['to'] ?? null)?->endOfDay() ?? $now->copy()->endOfDay(),
            ],
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
        };
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        // the period of the same length right before this one (for "up / down compared with before")
        $prevFrom = $prevTo = null;
        if ($key !== 'all') {
            $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);
            $prevTo = $from->copy()->subDay()->endOfDay();
            $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();
        }

        $label = $key === 'all'
            ? 'All time'
            : (in_array($key, ['today', 'yesterday'], true) ? self::PRESETS[$key] : (self::PRESETS[$key] ?? 'Custom range').' · '.$from->format('j M').($from->isSameDay($to) ? '' : ' – '.$to->format('j M Y')));

        return ['from' => $from, 'to' => $to, 'prev_from' => $prevFrom, 'prev_to' => $prevTo, 'label' => $label, 'key' => $key];
    }

    private static function date(mixed $v): ?Carbon
    {
        try {
            return $v ? Carbon::parse($v) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Counts per day (up to ~6 weeks), per week (up to ~6 months) or per month, for charts and the small graphs on number cards.
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    public static function series(Builder $query, string $column, array $r): array
    {
        $from = $r['from'];
        $to = $r['to'];
        if ($r['key'] === 'all') {
            $first = (clone $query)->min($column);
            $from = $first ? Carbon::parse($first)->startOfDay() : $to->copy()->subDays(29)->startOfDay();
        }
        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $unit = $days <= 45 ? 'day' : ($days <= 200 ? 'week' : 'month');

        $dates = (clone $query)->whereBetween($column, [$from, $to])->pluck($column);

        $buckets = [];
        $cursor = match ($unit) {
            'day' => $from->copy()->startOfDay(),
            'week' => $from->copy()->startOfWeek(),
            default => $from->copy()->startOfMonth(),
        };
        while ($cursor->lte($to)) {
            $buckets[$cursor->format('Y-m-d')] = ['label' => match ($unit) {
                'day' => $cursor->format('j M'),
                'week' => $cursor->format('j M'),
                default => $cursor->format('M Y'),
            }, 'n' => 0];
            $cursor = match ($unit) {
                'day' => $cursor->copy()->addDay(),
                'week' => $cursor->copy()->addWeek(),
                default => $cursor->copy()->addMonth(),
            };
        }
        foreach ($dates as $d) {
            $d = $d instanceof CarbonInterface ? $d : Carbon::parse($d);
            $k = match ($unit) {
                'day' => $d->format('Y-m-d'),
                'week' => $d->copy()->startOfWeek()->format('Y-m-d'),
                default => $d->copy()->startOfMonth()->format('Y-m-d'),
            };
            if (isset($buckets[$k])) {
                $buckets[$k]['n']++;
            }
        }

        return ['labels' => array_column($buckets, 'label'), 'data' => array_column($buckets, 'n')];
    }

    /** "12% more than the period before" style text for a number card. @return array{0: string, 1: string, 2: string} description, icon, colour */
    public static function trend(int|float $now, int|float|null $before, bool $upIsGood = true): array
    {
        if ($before === null) {
            return ['All time', '', 'gray'];
        }
        if ($before == 0) {
            return [$now > 0 ? 'New (nothing in the period before)' : 'No change', '', 'gray'];
        }
        $pct = round(($now - $before) / $before * 100);
        if ($pct == 0) {
            return ['Same as the period before', '', 'gray'];
        }
        $up = $pct > 0;

        return [abs($pct).'% '.($up ? 'more' : 'less').' than before ('.$before.')', $up ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down', ($up === $upIsGood) ? 'success' : 'danger'];
    }
}
