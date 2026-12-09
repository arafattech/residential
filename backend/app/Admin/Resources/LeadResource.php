<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Form\Schema;
use App\Admin\Http\Controllers\LeadController;
use App\Admin\Resource;
use App\Admin\Support\Action;
use App\Admin\Table\BulkAction;
use App\Admin\Table\Column;
use App\Admin\Table\Filter;
use App\Models\Lead;
use App\Models\Project;
use App\Models\User;
use App\Support\Crm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * The sales pipeline. Who sees what is decided by App\Support\Crm (managers and admins see every lead, a Sales Agent
 * only their own), the round-robin owner and the timeline entries for status/owner changes live on the Lead model.
 */
class LeadResource extends Resource
{
    /** Where the notes/tasks panels keep what was typed when their form had errors (the edit form uses old()). */
    public const PANEL_INPUT = 'lead_panel_input';

    protected string $model = Lead::class;

    protected string $icon = 'users';

    protected string $group = 'CRM';

    protected int $sort = 10;

    protected string $defaultSort = 'created_at';

    protected string $defaultDirection = 'desc';

    // ---- who may do what ----------------------------------------------------------------------------------------

    public function abilities(): array
    {
        return [
            'view-all' => 'See every lead and customer, and hand leads out (without it: only the leads given to them)',
            'receive' => 'Can be given leads (listed under "Assign to")',
            'auto' => 'Gets new website leads by itself, one person after the other',
        ];
    }

    public function abilityLabels(): array
    {
        return ['view-all' => 'All leads', 'receive' => 'Gets leads', 'auto' => 'Auto leads'];
    }

    public function flags(): array
    {
        return ['receive', 'auto'];
    }

    /** Admins run the pipeline (and delete); managers see everything and get leads; agents get leads, also by themselves. */
    public function defaultAccess(): array
    {
        return [
            'Admin' => [...$this->actions(), 'view-all'],
            'Sales Manager' => ['view', 'create', 'edit', 'view-all', 'receive'],
            'Sales Agent' => ['view', 'create', 'edit', 'receive', 'auto'],
        ];
    }

    /** Sales Agents only ever see their own leads (also for direct links: anything else is a 404). */
    public function query(): Builder
    {
        return Lead::query()->visibleTo(auth()->user());
    }

    public function navBadge(?User $user): ?string
    {
        $n = Lead::query()->visibleTo($user)->where('status', 'new')->count();

        return $n ? (string) $n : null;
    }

    public function navBadgeTitle(): ?string
    {
        return 'New leads';
    }

    // ---- list ---------------------------------------------------------------------------------------------------

    public function columns(): array
    {
        return [
            Column::dateTime('created_at')->label('Received')->sortable(),
            Column::text('name')->searchable()->bold(),
            Column::badge('type')->format(fn ($v) => Crm::TYPES[$v] ?? $v)->color(fn () => 'primary')->sortable(),
            Column::badge('status')->format(fn ($v) => Crm::STATUSES[$v] ?? $v)->color(fn ($v) => Crm::STATUS_COLORS[$v] ?? 'gray')->sortable(),
            Column::text('phone')->searchable(),
            Column::text('email')->label('Email address')->searchable(),
            Column::text('project.name')->label('Project')->toggleable(),
            Column::text('assignee.name')->label('Assigned to')->placeholder('Nobody')->toggleable(),
            Column::text('source')->toggleable(),
            Column::text('land_address')->toggleable(hiddenByDefault: true),
            Column::text('land_size')->toggleable(hiddenByDefault: true),
            Column::text('budget')->toggleable(hiddenByDefault: true),
            Column::text('page_url')->toggleable(hiddenByDefault: true),
        ];
    }

    public function filters(): array
    {
        $manager = fn () => Crm::seesAll(auth()->user());

        return [
            Filter::select('type', Crm::TYPES)->multiple(),
            Filter::select('status', Crm::STATUSES)->multiple(),
            Filter::relation('project_id', 'project_id', Project::class)->label('Project'),
            Filter::select('source', fn () => Lead::query()->whereNotNull('source')->distinct()->orderBy('source')->pluck('source', 'source')->all()),
            Filter::select('assigned_to', fn () => Crm::agents())->label('Assigned to')->visible($manager),
            Filter::toggle('unassigned', fn (Builder $q) => $q->whereNull('assigned_to'))->label('Not assigned')->visible($manager),
            Filter::dateRange('received', 'created_at')->label('Received'),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::make('assign', 'Assign to...', $this->routeName('bulk-assign'))->icon('user-plus')
                ->choose('assigned_to', 'Assign to', fn () => Crm::agents())
                ->visible(fn () => Crm::seesAll(auth()->user())),
            BulkAction::make('status', 'Change status...', $this->routeName('bulk-status'))->icon('refresh')
                ->choose('status', 'Status', Crm::STATUSES),
        ];
    }

    /** The CSV holds what the list shows now: the same search and filters travel with the link. */
    public function listActions(): array
    {
        return [
            Action::link('Export CSV', route($this->routeName('export'), request()->only(['search', 'filters'])))
                ->icon('download')
                ->visible(fn () => Crm::seesAll(auth()->user())),
        ];
    }

    // ---- form ---------------------------------------------------------------------------------------------------

    public function fields(): array
    {
        $manager = Crm::seesAll(auth()->user());

        return [
            Field::section('Contact', [
                Field::text('name')->required()->max(160),
                Field::tel('phone')->max(50),
                Field::email('email')->label('Email address')->max(160),
                Field::select('type', Crm::TYPES)->required()->default('contact'),
                Field::textarea('message', 4)->full(),
            ])->columns(2),

            Field::section('Pipeline', [
                Field::select('status', Crm::STATUSES)->required()->default('new')->noBlank(),
                // an agent cannot hand a lead to someone else: the box is only shown and always holds themselves
                Field::select('assigned_to', fn () => Crm::agents())->label('Assigned to')->placeholderText('Nobody yet')
                    ->readonly(! $manager)->default(fn () => $manager ? null : auth()->id()),
                Field::select('project_id')->label('Project')->relation(Project::class)->placeholderText('None'),
                Field::text('budget')->max(120),
                Field::text('preferred_unit_size')->max(120),
                Field::text('source')->default('website')->max(30),
            ])->columns(3),

            Field::section('Land', [
                Field::text('land_address')->max(255),
                Field::text('land_size')->label('Land size (katha)')->max(60),
            ])->columns(2)->showWhen('type', ['landowner']),

            Field::section('Where it came from', [
                Field::text('page_url')->label('Page')->readonly(),
                Field::text('ip')->label('IP address')->readonly(),
                Field::textarea('utm', 2)->label('Campaign (UTM)')->readonly()->full()->virtual(fn ($lead) => self::utmText($lead)),
            ])->columns(2)->collapsed(),
        ];
    }

    /** The campaign data as "key: value" lines. */
    private static function utmText(mixed $lead): ?string
    {
        $utm = data_get($lead, 'utm');
        if (! is_array($utm)) {
            return $utm === null ? null : (string) $utm;
        }

        return collect($utm)->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v)))->implode("\n");
    }

    /** A Sales Agent who adds a lead owns it (otherwise round-robin would hand it to someone else). */
    public function mutateBeforeCreate(array $data, Request $request): array
    {
        if (! Crm::seesAll($request->user())) {
            $data['assigned_to'] = $request->user()->id;
        }

        return $this->withSource($data);
    }

    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        return $this->withSource($data);
    }

    /** The source can be left empty in the form, but the column cannot be empty: it falls back to its default. */
    private function withSource(array $data): array
    {
        $data['source'] = $data['source'] ?? 'website';

        return $data;
    }

    // ---- edit page: buttons and the two panels under the form ----------------------------------------------------

    public function recordActions(Model $record): array
    {
        if ($record->customer) {
            return [Action::link('Open customer', route('admin.customers.edit', ['record' => $record->customer->getKey()]))->icon('user')];
        }

        return [
            Action::post('Convert to customer', route($this->routeName('convert'), ['record' => $record->getKey()]))
                ->icon('check-badge')->color('success')
                ->confirm('Convert to customer', 'Creates a customer from this lead and marks the lead as Won.'),
        ];
    }

    public function editFooterView(): ?string
    {
        return 'admin.leads.panels';
    }

    public function editFooterData(Model $record): array
    {
        $typed = (array) session(self::PANEL_INPUT, []);
        $activityFields = $this->activityFields();
        $taskFields = $this->taskFields();

        return [
            'activities' => $record->activities()->reorder()->orderByDesc('created_at')->orderByDesc('id')->with('user:id,name')
                ->paginate(10, ['*'], 'activities_page')->withQueryString()->fragment('timeline'),
            'tasks' => $record->tasks()->orderBy('due_at')->orderBy('id')->with('user:id,name')
                ->paginate(10, ['*'], 'tasks_page')->withQueryString()->fragment('tasks'),
            'activityFields' => $activityFields,
            'activityValues' => array_replace(Schema::defaults($activityFields), (array) ($typed['activity'] ?? [])),
            'taskFields' => $taskFields,
            'taskValues' => array_replace(Schema::defaults($taskFields), (array) ($typed['task'] ?? [])),
        ];
    }

    /** What a person may log by hand (status changes are written by the model itself). @return array<string, string> */
    public function activityTypes(): array
    {
        return collect(Crm::ACTIVITY_TYPES)->except('status_change')->all();
    }

    /** The "Add note / call / visit" form of the timeline. @return list<Field> */
    public function activityFields(): array
    {
        return [
            Field::select('type', $this->activityTypes())->required()->default('note'),
            Field::textarea('body', 4)->label('What happened')->required()->full(),
        ];
    }

    /** The "Add follow-up" form of the tasks. @return list<Field> */
    public function taskFields(): array
    {
        return [
            Field::text('title')->label('Task')->required()->max(190)->full(),
            Field::datetime('due_at')->label('Due')->required(),
        ];
    }

    // ---- extra routes -------------------------------------------------------------------------------------------

    public function routes(): void
    {
        Route::get('export', [LeadController::class, 'export'])->name('export');
        Route::post('bulk-assign', [LeadController::class, 'bulkAssign'])->name('bulk-assign');
        Route::post('bulk-status', [LeadController::class, 'bulkStatus'])->name('bulk-status');
        Route::post('{record}/convert', [LeadController::class, 'convert'])->name('convert');
        Route::post('{record}/activities', [LeadController::class, 'storeActivity'])->name('activities.store');
        Route::post('{record}/tasks', [LeadController::class, 'storeTask'])->name('tasks.store');
        Route::post('{record}/tasks/{task}/done', [LeadController::class, 'doneTask'])->name('tasks.done');
        Route::delete('{record}/tasks/{task}', [LeadController::class, 'destroyTask'])->name('tasks.destroy');
    }
}
