<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Support\Action;
use App\Admin\Table\Column;
use App\Models\Customer;
use App\Models\Project;
use App\Support\Crm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Leads that were won and converted. Customers are only made by "Convert to customer" on a lead, never by hand. */
class CustomerResource extends Resource
{
    protected string $model = Customer::class;

    protected string $icon = 'check-badge';

    protected string $group = 'CRM';

    protected int $sort = 20;

    protected string $defaultSort = 'created_at';

    protected string $defaultDirection = 'desc';

    protected bool $creatable = false;

    /** Only admins delete a customer; the whole sales team sees and edits them (which ones: see query()). */
    public function defaultAccess(): array
    {
        return ['Admin' => $this->actions(), 'Sales Manager' => ['view', 'edit'], 'Sales Agent' => ['view', 'edit']];
    }

    /** The old list had no "Delete selected": a customer is deleted from its own page, by admins only. */
    protected bool $bulkDeletable = false;

    /** An agent sees the customers that came from their own leads. */
    public function query(): Builder
    {
        $q = Customer::query();
        $user = auth()->user();

        return Crm::seesAll($user) ? $q : $q->whereHas('lead', fn ($lead) => $lead->where('assigned_to', $user?->id ?? 0));
    }

    public function columns(): array
    {
        return [
            Column::dateTime('created_at', 'd M Y')->label('Converted')->sortable(),
            Column::text('name')->searchable(),
            Column::text('phone')->searchable(),
            Column::text('email')->searchable(),
            Column::text('project.name')->label('Project'),
            Column::text('convertedBy.name')->label('Converted by')->placeholder('-'),
        ];
    }

    public function fields(): array
    {
        return [
            Field::section(null, [
                Field::text('name')->required()->max(160),
                Field::tel('phone')->max(50),
                Field::email('email')->max(160),
                Field::select('project_id')->label('Project')->relation(Project::class)->placeholderText('None'),
                Field::textarea('notes', 5)->full(),
            ])->columns(2),
        ];
    }

    public function recordActions(Model $record): array
    {
        if (! $record->lead_id) {
            return [];
        }

        return [Action::link('Open original lead', route('admin.leads.edit', ['record' => $record->lead_id]))->icon('groups')];
    }
}
