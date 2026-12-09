<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Admin\Table\Filter;
use Spatie\Activitylog\Models\Activity;

/** Read-only audit trail: who changed what, and when. Admins only. Nothing can be added, changed or deleted here. */
class ActivityLogResource extends Resource
{
    protected string $model = Activity::class;

    protected ?string $slug = 'activity-logs';

    protected ?string $label = 'log entry';

    protected ?string $navLabel = 'Audit log';

    protected string $icon = 'list';

    protected string $group = 'System';

    protected int $sort = 20;

    protected array $roles = ['Super Admin', 'Admin'];

    // newest first; the id is used instead of created_at because entries of the same second keep a fixed order that way
    protected string $defaultSort = 'id';

    protected bool $creatable = false;

    protected bool $editable = false;

    protected bool $deletable = false;

    public function columns(): array
    {
        return [
            Column::dateTime('created_at', 'd M Y H:i:s')->label('When')->sortable(),
            Column::text('causer.name')->label('Who')->placeholder('System / website'),
            Column::badge('log_name')->label('Area'),
            Column::badge('event'),
            Column::text('subject_type')->label('Record')
                ->format(fn ($type, Activity $r) => class_basename((string) $type).' #'.$r->subject_id),
            Column::text('changes')->label('Changes')->state(fn (Activity $r) => $this->changes($r))->wrap()->limit(160),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('log_name', fn () => Activity::query()->whereNotNull('log_name')->distinct()->orderBy('log_name')->pluck('log_name', 'log_name')->all())->label('Area'),
            Filter::select('event', ['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']),
        ];
    }

    /** "status: new → won; assigned_to:  → 2" (what was there before, when it is known, then what it is now). */
    private function changes(Activity $activity): string
    {
        $changes = $activity->changes();
        $old = $changes['old'] ?? [];
        $text = fn ($value) => is_array($value) ? json_encode($value) : $value;

        return collect($changes['attributes'] ?? [])
            ->map(fn ($value, $key) => $key.': '.(array_key_exists($key, $old) ? $text($old[$key]).' → ' : '').$text($value))
            ->implode('; ');
    }
}
