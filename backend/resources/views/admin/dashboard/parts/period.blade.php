{{-- The period picker: a small GET form (?range=last_7, ?range=custom&from=..&to=..). Same presets and texts as the old date range. --}}
@php $today = now()->toDateString(); @endphp
<form method="GET" action="{{ route('admin.dashboard') }}" class="dash-period" data-period>
    <details class="menu period-menu" @if ($periodErrors->any()) open @endif>
        <summary class="btn" title="Change the period">
            <x-admin.icon name="calendar"/> <span>{{ $range->label }}</span> <x-admin.icon name="chevron-down"/>
        </summary>
        <div class="menu-panel period-panel">
            <div>
                <h2 class="period-title">Date range</h2>
                <p class="muted">All numbers, charts and lists on this page follow the period you choose.</p>
            </div>
            <div>
                <label class="label" for="period-range">Period</label>
                <select id="period-range" class="input @if ($periodErrors->has('range')) is-invalid @endif" name="range">
                    @foreach (\App\Admin\Support\DashboardRange::PRESETS as $key => $name)
                        <option value="{{ $key }}" @selected($input['range'] === $key)>{{ $name }}</option>
                    @endforeach
                </select>
                @if ($periodErrors->has('range'))<p class="error">{{ $periodErrors->first('range') }}</p>@endif
            </div>
            <div class="period-custom" data-period-custom>
                <div>
                    <label class="label" for="period-from">From</label>
                    <input id="period-from" class="input @if ($periodErrors->has('from')) is-invalid @endif" type="date" name="from" max="{{ $today }}" value="{{ $input['from'] }}">
                    @if ($periodErrors->has('from'))<p class="error">{{ $periodErrors->first('from') }}</p>@endif
                </div>
                <div>
                    <label class="label" for="period-to">To</label>
                    <input id="period-to" class="input @if ($periodErrors->has('to')) is-invalid @endif" type="date" name="to" max="{{ $today }}" value="{{ $input['to'] }}">
                    @if ($periodErrors->has('to'))<p class="error">{{ $periodErrors->first('to') }}</p>@endif
                </div>
            </div>
            <div class="period-actions">
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </div>
    </details>
</form>
