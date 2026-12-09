{{-- Follow-up tasks with a due date. A task that is past due and still open is shown in red. --}}
<section class="card lead-panel" id="tasks">
    <header class="lead-panel-head"><h3>Follow-up tasks</h3></header>

    <details class="panel-add" @if ($errors->hasAny(['task.title', 'task.due_at'])) open @endif>
        <summary class="btn btn-sm"><x-admin.icon name="plus"/> Add follow-up</summary>
        <form method="POST" class="panel-form" action="{{ route($resource->routeName('tasks.store'), ['record' => $record->getKey()]) }}">
            @csrf
            <h4>New follow-up task</h4>
            @include('admin.form.fields', [
                'fields' => $taskFields, 'values' => $taskValues, 'prefix' => 'task', 'keyPrefix' => 'task', 'depth' => 0,
                'record' => null, 'operation' => 'create', 'columns' => 1, 'titleField' => null,
            ])
            <div class="panel-form-actions"><button type="submit" class="btn btn-primary btn-sm">Create</button></div>
        </form>
    </details>

    @if ($tasks->isEmpty())
        <div class="panel-empty">No follow-up tasks yet.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Task</th><th>Due</th><th>Done</th><th>Owner</th><th class="col-actions"></th></tr>
                </thead>
                <tbody>
                    @foreach ($tasks as $task)
                        @php $overdue = ! $task->done_at && $task->due_at?->isPast(); @endphp
                        <tr>
                            <td><span class="cell-text is-wrap">{{ $task->title }}</span></td>
                            <td><span class="cell-text {{ $overdue ? 'text-danger' : '' }}">{{ $task->due_at?->format('d M Y H:i') ?? '—' }}</span></td>
                            <td><span class="cell-text">{{ $task->done_at?->format('d M Y H:i') ?? 'Open' }}</span></td>
                            <td><span class="cell-text">{{ $task->user?->name ?? '-' }}</span></td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    @unless ($task->done_at)
                                        <form method="POST" class="inline-form" action="{{ route($resource->routeName('tasks.done'), ['record' => $record->getKey(), 'task' => $task->getKey()]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success"><x-admin.icon name="check"/> Mark done</button>
                                        </form>
                                    @endunless
                                    <x-admin.delete :url="route($resource->routeName('tasks.destroy'), ['record' => $record->getKey(), 'task' => $task->getKey()])" label="task" compact/>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($tasks->hasPages())
            <div class="list-foot">
                <span class="muted">Showing {{ $tasks->firstItem() }} to {{ $tasks->lastItem() }} of {{ $tasks->total() }}</span>
                {{ $tasks->onEachSide(1)->links('admin.partials.pagination') }}
            </div>
        @endif
    @endif
</section>
