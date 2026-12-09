<div class="card dash-card">
    <header class="dash-card-head">
        <h2 class="dash-card-title" id="w-{{ $widget->key() }}-title">{{ $d['title'] }}</h2>
        <span class="muted">{{ number_format($d['total']) }} {{ $d['unit'] }}</span>
    </header>
    <div class="dash-card-body">
        @include('admin.dashboard.parts.bars', ['empty' => 'No leads in this period'])
    </div>
</div>
