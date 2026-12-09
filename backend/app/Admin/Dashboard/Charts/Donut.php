<?php

namespace App\Admin\Dashboard\Charts;

/** The ring of a donut chart: how long each slice is, so the Blade partial only prints circles. */
final class Donut
{
    /** Colours of the chart palette (--viz-1 ... --viz-5 in dashboard.css). More parts are folded into "Other". */
    public const SLOTS = 5;

    private const RADIUS = 46;

    /** The gap between two slices, in the same unit as the ring (the viewBox is 120 wide). */
    private const GAP = 2;

    /**
     * Put every row whose colour slot is 'other' into one "Other" row at the end.
     *
     * @param  list<array{key: string, label: string, value: int, slot: int|string}>  $rows
     * @return list<array{key: string, label: string, value: int, slot: int|string}>
     */
    public static function fold(array $rows): array
    {
        $kept = [];
        $other = 0;
        foreach ($rows as $row) {
            if ($row['slot'] === 'other') {
                $other += $row['value'];
            } else {
                $kept[] = $row;
            }
        }
        if ($other > 0) {
            $kept[] = ['key' => 'other', 'label' => 'Other', 'value' => $other, 'slot' => 'other'];
        }

        return $kept;
    }

    /**
     * @param  list<array{key: string, label: string, value: int, slot: int|string}>  $rows
     * @return array{radius: int, slices: list<array<string, mixed>>}
     */
    public static function make(array $rows, int $total): array
    {
        $ring = 2 * M_PI * self::RADIUS;
        $parts = array_values(array_filter($rows, fn ($r) => $r['value'] > 0));
        $gap = count($parts) > 1 ? self::GAP : 0;

        $slices = [];
        $start = 0.0;
        foreach ($parts as $row) {
            $length = $row['value'] / $total * $ring;
            $visible = max(0.5, $length - $gap);
            $slices[] = $row + [
                'share' => (int) round($row['value'] / $total * 100),
                'dash' => round($visible, 2).' '.round($ring - $visible, 2),
                'offset' => -round($start + $gap / 2, 2),
            ];
            $start += $length;
        }

        return ['radius' => self::RADIUS, 'slices' => $slices];
    }
}
