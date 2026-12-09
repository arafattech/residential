{{-- Timeline: notes, calls, emails, visits, status and owner changes. Newest first. --}}
<section class="card lead-panel" id="timeline">
    <header class="lead-panel-head"><h3>Timeline</h3></header>

    <details class="panel-add" @if ($errors->hasAny(['activity.type', 'activity.body'])) open @endif>
        <summary class="btn btn-sm"><x-admin.icon name="plus"/> Add note / call / visit</summary>
        <form method="POST" class="panel-form" action="{{ route($resource->routeName('activities.store'), ['record' => $record->getKey()]) }}">
            @csrf
            <h4>Add to timeline</h4>
            @include('admin.form.fields', [
                'fields' => $activityFields, 'values' => $activityValues, 'prefix' => 'activity', 'keyPrefix' => 'activity', 'depth' => 0,
                'record' => null, 'operation' => 'create', 'columns' => 1, 'titleField' => null,
            ])
            <div class="panel-form-actions"><button type="submit" class="btn btn-primary btn-sm">Create</button></div>
        </form>
    </details>

    @if ($activities->isEmpty())
        <div class="panel-empty">No timeline entries yet.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>When</th><th>Type</th><th>Details</th><th>By</th></tr>
                </thead>
                <tbody>
                    @foreach ($activities as $activity)
                        <tr>
                            <td><span class="cell-text">{{ $activity->created_at?->format('d M Y H:i') }}</span></td>
                            <td><span class="badge badge-primary">{{ \App\Support\Crm::ACTIVITY_TYPES[$activity->type] ?? $activity->type }}</span></td>
                            <td><span class="cell-text is-wrap lead-note">{{ $activity->body }}</span></td>
                            <td><span class="cell-text">{{ $activity->user?->name ?? 'System' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($activities->hasPages())
            <div class="list-foot">
                <span class="muted">Showing {{ $activities->firstItem() }} to {{ $activities->lastItem() }} of {{ $activities->total() }}</span>
                {{ $activities->onEachSide(1)->links('admin.partials.pagination') }}
            </div>
        @endif
    @endif
</section>
