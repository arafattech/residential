<div class="card dash-card">
    <header class="dash-card-head">
        <h2 class="dash-card-title" id="w-{{ $widget->key() }}-title">{{ $d['title'] }}</h2>
    </header>
    <div class="dash-card-body">
        @include('admin.dashboard.parts.donut', ['empty' => 'No projects are on the website', 'icon' => 'building'])
    </div>
</div>
