<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Http\Controllers\JobApplicationController;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Admin\Table\Filter;
use App\Models\JobApplication;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;

/**
 * CV applications that arrive from the careers page. They are never created here; the team opens one, reads it,
 * downloads the CV and moves the status on (new, shortlisted, interview ...).
 */
class JobApplicationResource extends Resource
{
    public const STATUSES = ['new' => 'New', 'shortlisted' => 'Shortlisted', 'interview' => 'Interview', 'rejected' => 'Rejected', 'hired' => 'Hired'];

    protected string $model = JobApplication::class;

    protected string $icon = 'clipboard';

    protected string $group = 'Careers';

    protected int $sort = 20;

    /** The sales managers see the applications too (they hand the CV leads on). */
    protected array $roles = ['Super Admin', 'Admin', 'Content Editor', 'Sales Manager'];

    protected string $defaultSort = 'created_at';

    protected bool $creatable = false;

    /** The old list had no "delete selected": an application is deleted from its own page only. */
    protected bool $bulkDeletable = false;

    /** GET /admin/job-applications/{application}/cv  (route name admin.job-applications.cv, same address as before) */
    public function routes(): void
    {
        Route::get('{application}/cv', [JobApplicationController::class, 'cv'])->name('cv');
    }

    public function columns(): array
    {
        return [
            Column::dateTime('created_at', 'd M Y H:i')->label('Applied')->sortable(),
            Column::text('name')->searchable(),
            Column::text('job_title')->label('Job')->searchable()->limit(40),
            Column::text('email')->searchable()->toggleable(),
            Column::text('phone')->toggleable(),
            Column::badge('status')->format(fn ($status) => self::STATUSES[$status] ?? $status)->sortable(),
            // the old row had a "CV" button next to "Open"
            Column::html('cv', fn ($value, Model $record) => view('admin.careers.cv-link', ['application' => $record])->render())->label(''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', self::STATUSES),
        ];
    }

    public function fields(): array
    {
        return [
            Field::section('Application', [
                $this->show('job_title', 'Job', fn ($r) => $r->job_title ?: '-'),
                $this->show('applied_on', 'Applied on', fn ($r) => $r->created_at?->format('d M Y H:i')),
                $this->show('applicant_name', 'Name', fn ($r) => $r->name),
                $this->show('applicant_email', 'Email', fn ($r) => $r->email),
                $this->show('applicant_phone', 'Phone', fn ($r) => $r->phone ?: '-'),
                Field::placeholder('cv', fn (?Model $record) => $record
                    ? new HtmlString('<a href="'.e(route('admin.job-applications.cv', $record)).'" target="_blank" rel="noopener">'.e($record->cv_name ?: 'Download CV').'</a>')
                    : '')->label('CV'),
                $this->show('applicant_message', 'Message', fn ($r) => $r->message ?: '-')->full(),
                Field::select('status', self::STATUSES)->required(),
            ])->columns(2),
        ];
    }

    /** One read-only line of the application (the form never posts it back). */
    private function show(string $name, string $label, Closure $value): Field
    {
        return Field::placeholder($name, fn (?Model $record) => $record ? (string) $value($record) : '')->label($label);
    }
}
