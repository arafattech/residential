<?php

namespace App\Admin\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

/**
 * The period chosen at the top of the dashboard, and the helpers every dashboard widget shares: the counts per
 * day / week / month for charts and the small graphs on the number cards, and the "12% more than before" text.
 *
 * It is a port of the old Filament class: same presets, same dates, same labels, same buckets. Two changes: it is an
 * object (widgets receive it), and series() counts in the database (one grouped query) instead of loading every row.
 */
final class DashboardRange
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

    public const DEFAULT = 'last_30';

    private function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        /** the period of the same length right before this one (null for "All time") */
        public readonly ?Carbon $prevFrom,
        public readonly ?Carbon $prevTo,
        public readonly string $label,
        public readonly string $key,
    ) {}

    // ---- building it --------------------------------------------------------------------------------------------

    /**
     * What the picker may send: a preset, and two dates that are needed (and may not lie in the future) for "custom".
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'range' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::PRESETS))],
            'from' => ['nullable', 'required_if:range,custom', 'date', 'before_or_equal:today'],
            'to' => ['nullable', 'required_if:range,custom', 'date', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'range.in' => 'Choose one of the periods in the list.',
            'from.required_if' => 'Choose the first day.',
            'to.required_if' => 'Choose the last day.',
            'from.date' => 'Enter a valid date.',
            'to.date' => 'Enter a valid date.',
            'from.before_or_equal' => 'The first day cannot be in the future.',
            'to.before_or_equal' => 'The last day cannot be in the future.',
        ];
    }

    /**
     * The period for the filters in the address (?range=..&from=..&to=..). Wrong filters give the default period and
     * their messages, so the picker can say what was wrong instead of silently showing other numbers.
     *
     * @param  array<string, mixed>  $input
     * @return array{0: self, 1: MessageBag}
     */
    public static function fromInput(array $input): array
    {
        $input = array_intersect_key($input, self::rules());
        $validator = Validator::make($input, self::rules(), self::messages());

        return $validator->fails()
            ? [self::make(null), $validator->errors()]
            : [self::make($validator->validated()), $validator->errors()];
    }

    /**
     * Turn the chosen filters ("range", "from", "to") into dates. Tolerant like the old class: unknown keys and
     * unreadable dates fall back to the last 30 days, and a "from" after the "to" is swapped.
     *
     * @param  array<string, mixed>|null  $f
     */
    public static function make(?array $f): self
    {
        $key = $f['range'] ?? self::DEFAULT;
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

        $prevFrom = $prevTo = null;
        if ($key !== 'all') {
            $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);
            $prevTo = $from->copy()->subDay()->endOfDay();
            $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();
        }

        $label = $key === 'all'
            ? 'All time'
            : (in_array($key, ['today', 'yesterday'], true) ? self::PRESETS[$key] : (self::PRESETS[$key] ?? 'Custom range').' · '.$from->format('j M').($from->isSameDay($to) ? '' : ' – '.$to->format('j M Y')));

        return new self($from, $to, $prevFrom, $prevTo, $label, $key);
    }

    private static function date(mixed $v): ?Carbon
    {
        try {
            return $v ? Carbon::parse($v) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** The same array the old resolve() returned. @return array{from: Carbon, to: Carbon, prev_from: ?Carbon, prev_to: ?Carbon, label: string, key: string} */
    public function toArray(): array
    {
        return ['from' => $this->from, 'to' => $this->to, 'prev_from' => $this->prevFrom, 'prev_to' => $this->prevTo, 'label' => $this->label, 'key' => $this->key];
    }

    // ---- using it in queries ------------------------------------------------------------------------------------

    /** @return array{0: Carbon, 1: Carbon} */
    public function bounds(): array
    {
        return [$this->from, $this->to];
    }

    /** The period right before this one, or null when there is none ("All time"). @return array{0: Carbon, 1: Carbon}|null */
    public function previousBounds(): ?array
    {
        return $this->prevFrom ? [$this->prevFrom, $this->prevTo] : null;
    }

    // ---- charts -------------------------------------------------------------------------------------------------

    /**
     * Where the buckets of a chart start and how wide they are: per day (up to ~6 weeks), per week (up to ~6 months)
     * or per month. For "All time" the chart starts at the first row of the query. Two series that share a chart must
     * share one window, so the lines line up.
     *
     * @return array{0: Carbon, 1: string} start, unit ("day", "week" or "month")
     */
    public function window(Builder $query, string $column): array
    {
        $from = $this->from;
        if ($this->key === 'all') {
            $first = (clone $query)->min($column);
            $from = $first ? Carbon::parse($first)->startOfDay() : $this->to->copy()->subDays(29)->startOfDay();
        }
        $days = (int) $from->copy()->startOfDay()->diffInDays($this->to->copy()->startOfDay()) + 1;

        return [$from, $days <= 45 ? 'day' : ($days <= 200 ? 'week' : 'month')];
    }

    /**
     * Counts per day, week or month, for charts and the small graphs on number cards.
     *
     * @param  array{0: Carbon, 1: string}|null  $window  from window(); leave out to use the query's own
     * @return array{labels: list<string>, data: list<int>}
     */
    public function series(Builder $query, string $column, ?array $window = null): array
    {
        [$from, $unit] = $window ?? $this->window($query, $column);
        $to = $this->to;

        // one row per day that has something, not one row per record
        $wrapped = $query->toBase()->getGrammar()->wrap($column);
        $perDay = (clone $query)->whereBetween($column, [$from, $to])
            ->toBase()->selectRaw("date({$wrapped}) as bucket_day, count(*) as n")->groupBy('bucket_day')->pluck('n', 'bucket_day');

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
        foreach ($perDay as $day => $n) {
            $d = $day instanceof CarbonInterface ? $day : Carbon::parse($day);
            $k = match ($unit) {
                'day' => $d->format('Y-m-d'),
                'week' => $d->copy()->startOfWeek()->format('Y-m-d'),
                default => $d->copy()->startOfMonth()->format('Y-m-d'),
            };
            if (isset($buckets[$k])) {
                $buckets[$k]['n'] += (int) $n;
            }
        }

        return ['labels' => array_column($buckets, 'label'), 'data' => array_column($buckets, 'n')];
    }

    /**
     * "12% more than the period before" text for a number card.
     *
     * @return array{0: string, 1: string, 2: string} description, icon (a name of the icon sprite, or ''), colour
     */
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

        return [abs($pct).'% '.($up ? 'more' : 'less').' than before ('.$before.')', $up ? 'trend-up' : 'trend-down', ($up === $upIsGood) ? 'success' : 'danger'];
    }
}
