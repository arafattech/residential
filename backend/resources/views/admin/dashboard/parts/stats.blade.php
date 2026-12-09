{{-- A heading and the number cards of a stats widget (lead-stats, site-stats). --}}
<h2 class="dash-heading" id="w-{{ $widget->key() }}-title">{{ $d['title'] }}</h2>
<div class="dash-stats">
    @foreach ($d['stats'] as $stat)
        <div class="card dash-stat">
            <div class="dash-stat-label">{{ $stat->label }}</div>
            <div class="dash-stat-value">{{ $stat->shown() }}</div>
            @if ($stat->description)
                <div class="dash-stat-desc is-{{ $stat->color }}">
                    <span>{{ $stat->description }}</span>
                    @if ($stat->icon)<x-admin.icon :name="$stat->icon"/>@endif
                </div>
            @endif
            @if ($stat->chart)
                @php $spark = \App\Admin\Dashboard\Charts\Sparkline::make($stat->chart); @endphp
                {{-- decorative: the label and the number already say it --}}
                <svg class="dash-spark is-{{ $stat->color }}" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                    <polygon class="dash-spark-area" points="{{ $spark['area'] }}"/>
                    <polyline class="dash-spark-line" points="{{ $spark['line'] }}"/>
                </svg>
            @endif
        </div>
    @endforeach
</div>
