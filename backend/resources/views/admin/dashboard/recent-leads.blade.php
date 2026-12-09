@php $rows = $d['rows']; $w = $d['widget']; @endphp
<div class="card dash-card">
    <header class="dash-card-head">
        <h2 class="dash-card-title" id="w-{{ $widget->key() }}-title">{{ $d['title'] }}</h2>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="dash-search">
            @foreach (collect(request()->except([$w->param('q'), $w->param('page')]))->filter(fn ($v) => is_string($v)) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <div class="search">
                <x-admin.icon name="search"/>
                <input type="search" name="{{ $w->param('q') }}" value="{{ $d['search'] }}" placeholder="Search by name" aria-label="Search leads by name" data-search>
            </div>
        </form>
    </header>
    @if ($rows->total() === 0)
        <div class="empty"><x-admin.icon name="users"/><h3>{{ $d['search'] !== '' ? 'No leads match your search' : 'No leads in this period' }}</h3></div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Received</th><th>Name</th><th>Type</th><th>Project</th><th>Status</th>
                        @if ($d['showOwner'])<th>Owner</th>@endif
                        <th class="col-actions"><span class="visually-hidden">Open</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr class="is-link" data-href="{{ $r['url'] }}">
                            <td class="dash-nowrap">{{ $r['received']->format('d M H:i') }}</td>
                            <td>{{ $r['name'] }}</td>
                            <td><span class="badge">{{ $r['type'] }}</span></td>
                            <td>@if ($r['project']){{ $r['project'] }}@else<span class="muted">—</span>@endif</td>
                            <td><span class="badge @if ($r['status_color'] !== 'gray') badge-{{ $r['status_color'] }} @endif">{{ $r['status'] }}</span></td>
                            @if ($d['showOwner'])
                                <td>@if ($r['owner']){{ $r['owner'] }}@else<span class="muted">Not assigned</span>@endif</td>
                            @endif
                            <td class="col-actions"><a class="btn btn-sm" href="{{ $r['url'] }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.dashboard.parts.table-foot')
    @endif
</div>
