@php $rows = $d['rows']; @endphp
<div class="card dash-card">
    <header class="dash-card-head">
        <h2 class="dash-card-title" id="w-{{ $widget->key() }}-title">{{ $d['title'] }}</h2>
    </header>
    @if ($rows->total() === 0)
        <div class="empty"><x-admin.icon name="clipboard"/><h3>No applications in this period</h3></div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Received</th><th>Name</th><th>Job</th><th>Email</th><th>Status</th>
                        <th class="col-actions"><span class="visually-hidden">Open</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr class="is-link" data-href="{{ $r['url'] }}">
                            <td class="dash-nowrap">{{ $r['received']->format('d M H:i') }}</td>
                            <td>{{ $r['name'] }}</td>
                            <td>@if ($r['job']){{ $r['job'] }}@else<span class="muted">—</span>@endif</td>
                            <td>{{ $r['email'] }}</td>
                            <td><span class="badge">{{ $r['status'] }}</span></td>
                            <td class="col-actions"><a class="btn btn-sm" href="{{ $r['url'] }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.dashboard.parts.table-foot')
    @endif
</div>
