<?php

namespace App\Admin\Dashboard\Charts;

/**
 * The shapes of a line chart, so the Blade partial only has to print them. Every position is a percentage of the plot
 * (x from the left, y from the top), so the chart fills any width and the text labels, laid over it in HTML, stay sharp.
 */
final class LineChart
{
    /** The most labels on the x axis that still fit side by side. */
    private const MAX_X_LABELS = 7;

    /**
     * @param  list<string>  $labels  one per x position
     * @param  list<array{key: string, label: string, data: list<int>, slot: int, area?: bool}>  $series
     * @return array{yTicks: list<array{label: string, y: float}>, xTicks: list<array{label: string, x: float, edge: ?string}>, series: list<array<string, mixed>>, hover: list<array<string, mixed>>, max: int}
     */
    public static function make(array $labels, array $series): array
    {
        $n = count($labels);
        $max = 0;
        foreach ($series as $s) {
            $max = max($max, ...($s['data'] ?: [0]));
        }
        [$yMax, $step] = self::scale($max);
        $y = fn (int|float $v): float => round(100 - $v / $yMax * 100, 2);

        $yTicks = [];
        for ($v = 0; $v <= $yMax; $v += $step) {
            $yTicks[] = ['label' => number_format($v), 'y' => $y($v)];
        }

        $xs = [];
        for ($i = 0; $i < $n; $i++) {
            $xs[] = $n > 1 ? round($i * 100 / ($n - 1), 2) : 50.0;
        }

        $shapes = [];
        foreach ($series as $s) {
            $points = [];
            foreach ($s['data'] as $i => $v) {
                $points[] = [$xs[$i], $y($v)];
            }
            $line = '';
            foreach ($points as $i => [$px, $py]) {
                $line .= ($i === 0 ? 'M' : ' L').$px.' '.$py;
            }
            $shapes[] = [
                'key' => $s['key'], 'label' => $s['label'], 'slot' => $s['slot'],
                // a single point has no line: only its dot is drawn
                'line' => count($points) > 1 ? $line : null,
                'fill' => ! empty($s['area']) && count($points) > 1 ? $line.' L'.end($points)[0].' 100 L'.$points[0][0].' 100 Z' : null,
                'end' => $points ? ['x' => end($points)[0], 'y' => end($points)[1], 'value' => end($s['data'])] : null,
            ];
        }

        $hover = [];
        foreach ($labels as $i => $label) {
            $hover[] = [
                'x' => $xs[$i], 'label' => $label,
                'values' => array_map(fn ($s) => $s['data'][$i] ?? 0, $series),
                'ys' => array_map(fn ($s) => $y($s['data'][$i] ?? 0), $series),
            ];
        }

        return ['yTicks' => $yTicks, 'xTicks' => self::xTicks($labels, $xs), 'series' => $shapes, 'hover' => $hover, 'max' => $max];
    }

    /**
     * The top of the y axis and the distance between its lines: whole numbers (these are counts), at most 5 steps,
     * and always some room above a tiny number so a 1 does not touch the top.
     *
     * @return array{0: int, 1: int}
     */
    public static function scale(int $max): array
    {
        $magnitude = 1;
        while (true) {
            foreach ([1, 2, 5] as $m) {
                if ($max <= $m * $magnitude * 5) {
                    $step = $m * $magnitude;
                    break 2;
                }
            }
            $magnitude *= 10;
        }

        return [max((int) ceil($max / $step) * $step, 3 * $step), $step];
    }

    /**
     * @param  list<string>  $labels
     * @param  list<float>  $xs
     * @return list<array{label: string, x: float, edge: ?string}>
     */
    private static function xTicks(array $labels, array $xs): array
    {
        $n = count($labels);
        if ($n === 0) {
            return [];
        }
        $every = $n <= self::MAX_X_LABELS ? 1 : (int) ceil(($n - 1) / (self::MAX_X_LABELS - 1));
        $picked = range(0, $n - 1, $every);
        // the last point is named too, unless it would sit right next to the label before it
        if (end($picked) !== $n - 1 && ($n - 1 - end($picked)) >= max(1, $every / 2)) {
            $picked[] = $n - 1;
        }

        return array_map(fn (int $i) => [
            'label' => $labels[$i], 'x' => $xs[$i],
            'edge' => $i === 0 ? 'first' : ($i === $n - 1 ? 'last' : null),
        ], $picked);
    }
}
