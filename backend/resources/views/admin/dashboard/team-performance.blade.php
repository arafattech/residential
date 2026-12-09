<div class="card dash-card">
    <header class="dash-card-head">
        <h2 class="dash-card-title" id="w-{{ $widget->key() }}-title">{{ $d['title'] }}</h2>
    </header>
    @if ($d['rows'] === [])
        <div class="empty"><x-admin.icon name="groups"/><h3>No sales people yet</h3></div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Person</th>
                        <th class="dash-num">Leads received</th><th class="dash-num">Won</th><th class="dash-num">Lost</th>
                        <th class="dash-num">Win rate</th><th class="dash-num">Open now</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($d['rows'] as $r)
                        <tr>
                            <td>{{ $r['name'] }}</td>
                            <td class="dash-num">{{ number_format($r['got']) }}</td>
                            <td class="dash-num text-success">{{ number_format($r['won']) }}</td>
                            <td class="dash-num text-danger">{{ number_format($r['lost']) }}</td>
                            <td class="dash-num">{{ $r['rate'] }}</td>
                            <td class="dash-num">{{ number_format($r['open']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
