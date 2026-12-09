{{-- Ranked horizontal bars: name, bar, number at the tip of the bar. $d has rows (label, value), total, unit; $empty is the text for "nothing". --}}
@if ($d['total'] === 0)
    <div class="empty"><x-admin.icon name="bars"/><p>{{ $empty }}</p></div>
@else
    @php $max = max(array_column($d['rows'], 'value')) ?: 1; @endphp
    <ul class="hbars" aria-label="{{ $d['title'] }}">
        @foreach ($d['rows'] as $row)
            <li class="hbar" title="{{ $row['label'] }}: {{ number_format($row['value']) }} {{ $d['unit'] }} ({{ round($row['value'] / $d['total'] * 100) }}%)">
                <span class="hbar-label">{{ $row['label'] }}</span>
                <span class="hbar-track">
                    <span class="hbar-fill @if ($row['value'] === 0) is-zero @endif" style="--p: {{ round($row['value'] / $max, 4) }}" aria-hidden="true"></span>
                    <span class="hbar-value">{{ number_format($row['value']) }}</span>
                </span>
            </li>
        @endforeach
    </ul>
@endif
