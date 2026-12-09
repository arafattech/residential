@php
    $labels = $d['labels'];
    $series = $d['series'];
    $totals = array_map(fn ($s) => array_sum($s['data']), $series);
    $nothing = array_sum($totals) === 0;
    $unitName = ['day' => 'Day', 'week' => 'Week starting', 'month' => 'Month'][$d['unit']] ?? 'Period';
@endphp
<div class="card dash-card">
    <header class="dash-card-head">
        <h2 class="dash-card-title" id="w-{{ $widget->key() }}-title">{{ $d['title'] }}</h2>
        <ul class="viz-legend" aria-label="The lines of the chart">
            @foreach ($series as $s)
                <li><span class="viz-key is-line" style="--c: var(--viz-{{ $s['slot'] }})" aria-hidden="true"></span>{{ $s['label'] }}</li>
            @endforeach
        </ul>
    </header>
    <div class="dash-card-body">
        @if ($nothing)
            <div class="empty"><x-admin.icon name="trend-up"/><p>No leads in this period</p></div>
        @else
            @php
                $chart = \App\Admin\Dashboard\Charts\LineChart::make($labels, $series);
                $parts = [];
                foreach ($series as $k => $s) {
                    $peak = max($s['data']);
                    $parts[] = $s['label'].': '.number_format($totals[$k]).' in total'.($peak > 0 ? ', the most at '.$labels[array_search($peak, $s['data'])].' ('.number_format($peak).')' : '');
                }
                $summary = implode('. ', $parts).'.';
                $hover = ['series' => array_map(fn ($s) => ['label' => $s['label'], 'slot' => $s['slot']], $series), 'points' => $chart['hover']];
            @endphp
            <figure class="viz">
                <div class="viz-plot">
                    <div class="viz-yaxis" aria-hidden="true">
                        @foreach ($chart['yTicks'] as $tick)
                            <span style="top: {{ $tick['y'] }}%">{{ $tick['label'] }}</span>
                        @endforeach
                    </div>
                    <div class="viz-canvas" data-line-chart data-chart='@json($hover)' tabindex="0" role="group" aria-label="{{ $d['title'] }}. Use the left and right arrow keys to read one point at a time.">
                        <svg class="viz-svg" viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-labelledby="lot-title lot-desc" focusable="false">
                            <title id="lot-title">{{ $d['title'] }}</title>
                            <desc id="lot-desc">{{ $summary }}</desc>
                            @foreach ($chart['yTicks'] as $tick)
                                <line class="viz-grid @if ($loop->first) is-base @endif" x1="0" x2="100" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}"/>
                            @endforeach
                            @foreach ($chart['series'] as $line)
                                @if ($line['fill'])<path class="viz-area" d="{{ $line['fill'] }}" style="--c: var(--viz-{{ $line['slot'] }})"/>@endif
                                @if ($line['line'])<path class="viz-path" d="{{ $line['line'] }}" style="--c: var(--viz-{{ $line['slot'] }})"/>@endif
                            @endforeach
                        </svg>
                        @foreach ($chart['series'] as $line)
                            @if ($line['end'])
                                <span class="viz-dot" style="left: {{ $line['end']['x'] }}%; top: {{ $line['end']['y'] }}%; --c: var(--viz-{{ $line['slot'] }})" aria-hidden="true"></span>
                            @endif
                        @endforeach
                        {{-- filled in by dashboard.js while the pointer (or the arrow keys) moves over the chart --}}
                        <div class="viz-cross" data-cross hidden aria-hidden="true"></div>
                        @foreach ($series as $s)
                            <span class="viz-dot" data-hover-dot hidden aria-hidden="true" style="--c: var(--viz-{{ $s['slot'] }})"></span>
                        @endforeach
                        <div class="viz-tip" data-tip hidden role="status"></div>
                    </div>
                    <div class="viz-xaxis" aria-hidden="true">
                        @foreach ($chart['xTicks'] as $tick)
                            <span @if ($tick['edge']) class="is-{{ $tick['edge'] }}" @endif style="left: {{ $tick['x'] }}%">{{ $tick['label'] }}</span>
                        @endforeach
                    </div>
                </div>
                <figcaption>
                    <details class="viz-data">
                        <summary>View as a table</summary>
                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr><th>{{ $unitName }}</th>@foreach ($series as $s)<th class="dash-num">{{ $s['label'] }}</th>@endforeach</tr>
                                </thead>
                                <tbody>
                                    @foreach ($labels as $i => $label)
                                        <tr><td>{{ $label }}</td>@foreach ($series as $s)<td class="dash-num">{{ number_format($s['data'][$i] ?? 0) }}</td>@endforeach</tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr><td>Total</td>@foreach ($totals as $total)<td class="dash-num">{{ number_format($total) }}</td>@endforeach</tr>
                                </tfoot>
                            </table>
                        </div>
                    </details>
                </figcaption>
            </figure>
        @endif
    </div>
</div>
