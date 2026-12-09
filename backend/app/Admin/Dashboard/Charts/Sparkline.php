<?php

namespace App\Admin\Dashboard\Charts;

/** The small graph on a number card: points in a 100 x 100 box that the SVG stretches to the card. */
final class Sparkline
{
    /**
     * @param  list<int>  $data
     * @return array{line: string, area: string}
     */
    public static function make(array $data): array
    {
        $data = array_values($data) ?: [0];
        if (count($data) === 1) {
            $data = [$data[0], $data[0]];
        }
        $n = count($data);
        $max = max(max($data), 1);

        $points = [];
        foreach ($data as $i => $v) {
            // 6 to 94: the line never touches the edge of the box, so its width is not cut off
            $points[] = round($i * 100 / ($n - 1), 2).','.round(94 - $v / $max * 88, 2);
        }
        $line = implode(' ', $points);

        return ['line' => $line, 'area' => $line.' 100,100 0,100'];
    }
}
