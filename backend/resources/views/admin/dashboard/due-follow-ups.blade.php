@php $rows = $d['rows']; @endphp
<div class="card dash-card">
    <header class="dash-card-head">
        <h2 class="dash-card-title" id="w-{{ $widget->key() }}-title">{{ $d['title'] }}</h2>
        <span class="muted">due in the next 2 days, or late</span>
    </header>
    @if ($rows->total() === 0)
        <div class="empty"><x-admin.icon name="check-badge"/><h3>Nothing due</h3></div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Due</th><th>Task</th><th>Lead</th>
                        @if ($d['showOwner'])<th>Owner</th>@endif
                        <th class="col-actions"><span class="visually-hidden">Open lead</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr class="is-link" data-href="{{ $r['url'] }}">
                            <td class="dash-nowrap {{ $r['late'] ? 'text-danger' : 'text-warning' }}">{{ $r['due']->format('d M H:i') }}@if ($r['late']) <span class="visually-hidden">(late)</span>@endif</td>
                            <td class="dash-wrap">{{ $r['task'] }}</td>
                            <td>{{ $r['lead'] }}</td>
                            @if ($d['showOwner'])<td>{{ $r['owner'] }}</td>@endif
                            <td class="col-actions"><a class="btn btn-sm" href="{{ $r['url'] }}">Open lead</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.dashboard.parts.table-foot')
    @endif
</div>
