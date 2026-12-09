{{-- A ring with the total in the middle and a list (name, number, share) next to it. $d has rows (label, value, slot), total, unit, title. --}}
@if ($d['total'] === 0)
    <div class="empty"><x-admin.icon :name="$icon ?? 'bars'"/><p>{{ $empty }}</p></div>
@else
    @php
        $ring = \App\Admin\Dashboard\Charts\Donut::make($d['rows'], $d['total']);
        $colour = fn ($slot) => $slot === 'other' ? 'var(--viz-other)' : 'var(--viz-'.$slot.')';
        $summary = collect($ring['slices'])->map(fn ($s) => $s['label'].' '.number_format($s['value']).' ('.$s['share'].'%)')->implode(', ');
        $id = 'donut-'.$widget->key();
    @endphp
    <div class="donut">
        <svg class="donut-ring" viewBox="0 0 120 120" role="img" aria-labelledby="{{ $id }}-t {{ $id }}-d" focusable="false">
            <title id="{{ $id }}-t">{{ $d['title'] }}</title>
            <desc id="{{ $id }}-d">{{ number_format($d['total']) }} {{ $d['unit'] }}: {{ $summary }}</desc>
            <g transform="rotate(-90 60 60)" fill="none" stroke-width="18">
                @foreach ($ring['slices'] as $s)
                    <circle class="donut-slice" cx="60" cy="60" r="{{ $ring['radius'] }}" style="--c: {{ $colour($s['slot']) }}" stroke-dasharray="{{ $s['dash'] }}" stroke-dashoffset="{{ $s['offset'] }}">
                        <title>{{ $s['label'] }}: {{ number_format($s['value']) }} {{ $d['unit'] }} ({{ $s['share'] }}%)</title>
                    </circle>
                @endforeach
            </g>
            <text class="donut-total" x="60" y="62" text-anchor="middle">{{ number_format($d['total']) }}</text>
            <text class="donut-unit" x="60" y="76" text-anchor="middle">{{ $d['unit'] }}</text>
        </svg>
        <ul class="donut-legend">
            @foreach ($ring['slices'] as $s)
                <li>
                    <span class="viz-key" style="--c: {{ $colour($s['slot']) }}" aria-hidden="true"></span>
                    <span class="donut-name">{{ $s['label'] }}</span>
                    <span class="donut-value">{{ number_format($s['value']) }}</span>
                    <span class="donut-share">{{ $s['share'] }}%</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
