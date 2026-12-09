<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Support\Toast;
use App\Admin\Table\Column;
use App\Admin\Table\Filter;
use App\Models\JobDepartment;
use App\Models\JobListing;
use App\Models\JobType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Job openings of the careers page. Whether one is really on the website depends on Open, the deadline and the publish date. */
class JobListingResource extends Resource
{
    public const LEVELS = ['Entry-Level', 'Mid-Level', 'Senior-Level', 'Executive'];

    protected string $model = JobListing::class;

    protected ?string $navLabel = 'Jobs';

    protected string $icon = 'briefcase';

    protected string $group = 'Careers';

    protected int $sort = 10;

    protected string $defaultSort = 'published_at';

    protected string $defaultDirection = 'desc';

    public function columns(): array
    {
        return [
            Column::text('position')->label('Job')->searchable()->limit(60),
            Column::text('department.name')->label('Department')->sortable(),
            Column::badge('type.name')->label('Type'),
            Column::date('deadline')->sortable()->color(fn ($value, JobListing $r) => $r->websiteState()[0] === 'Deadline passed' ? 'danger' : null),
            Column::count('applications', 'Applications'),
            Column::toggle('is_open')->label('Open'),
            Column::badge('on_website')->label('On website')
                ->state(fn (JobListing $r) => $r->websiteState()[0])
                ->color(fn ($value, JobListing $r) => $r->websiteState()[1])
                ->tooltip(fn (JobListing $r) => $r->websiteState()[2]),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::relation('department', 'department_id', JobDepartment::class),
        ];
    }

    /**
     * Switching a job on is not enough when its deadline has passed: say so instead of leaving the owner guessing.
     * The page reloads either way, because the "On website" column (and the deadline colour) depend on the new state.
     */
    public function toggled(Model $record, string $field, bool $state): ?array
    {
        [$label, , $why] = $record->websiteState();

        if ($state && $label !== 'Visible') {
            return ['toast' => Toast::make('warning', 'Switched on, but still not on the website', $why, persistent: true), 'reload' => true];
        }

        return ['reload' => true];
    }

    public function fields(): array
    {
        return [
            Field::section('Job', [
                Field::text('position')->label('Job title')->required()->max(190)->full()->slugTarget(),
                Field::slug(190, 'Web address: /career/your-slug.'),
                Field::select('department_id')->label('Department')->relation(JobDepartment::class)->required(),
                Field::select('job_type_id')->label('Job type')->relation(JobType::class),
                // the old form could add a job type from a pop-up next to the list; there is no pop-up here, so a name typed
                // in this box is created (or reused when it already exists) and chosen for the job (see useNewJobType)
                Field::text('new_job_type')->label('Or add a new job type')->max(255)->help('Type a name to create that type and use it for this job.'),
                Field::select('level', fn () => $this->levels()),
                Field::text('location')->default('Dhaka')->max(120),
                Field::date('deadline')->label('Application deadline')
                    ->help('The job disappears from the website after this day, even when Open is on. Leave empty for no deadline.'),
                Field::toggle('is_open')->label('Open (visible on the website)')->default(true),
                Field::placeholder('website_state', fn (?Model $record, array $state) => $this->websiteState($state))
                    ->label('On the website now')->full(),
            ])->columns(2),
            Field::section('Description', [
                Field::rich('description', ['bold', 'italic', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo']),
            ]),
        ];
    }

    public function mutateBeforeCreate(array $data, Request $request): array
    {
        return $this->useNewJobType($data);
    }

    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        return $this->useNewJobType($data);
    }

    /** A job type typed in "Or add a new job type" wins over the one picked in the list. */
    private function useNewJobType(array $data): array
    {
        $name = trim((string) ($data['new_job_type'] ?? ''));
        unset($data['new_job_type']); // not a column

        if ($name !== '') {
            // compared in lower case so "full time" finds "Full Time" on every database (MySQL does it by itself, SQLite does not)
            $type = JobType::query()->whereRaw('LOWER(name) = ?', [Str::lower($name)])->first() ?? JobType::create(['name' => $name]);
            $data['job_type_id'] = $type->getKey();
        }

        return $data;
    }

    /**
     * The four levels, plus the level this job already has when it is something else (old jobs say "Entry-level"):
     * without it the form could not show that value and saving would silently empty it.
     *
     * @return array<string, string>
     */
    private function levels(): array
    {
        $levels = array_combine(self::LEVELS, self::LEVELS);

        $id = request()->route('record');
        $current = $id ? JobListing::query()->whereKey($id)->value('level') : null;
        if (filled($current) && ! isset($levels[$current])) {
            $levels[$current] = $current;
        }

        return $levels;
    }

    /** The "On the website now" note: what the website does with the job as the form stands right now. */
    private function websiteState(array $state): string
    {
        $deadline = ($state['deadline'] ?? null) ?: null;
        if ($deadline !== null && ! Carbon::canBeCreatedFromFormat((string) $deadline, 'Y-m-d')) {
            return ''; // not a real date (yet): keep the note empty
        }

        $job = new JobListing(['is_open' => filter_var($state['is_open'] ?? false, FILTER_VALIDATE_BOOLEAN), 'deadline' => $deadline]);
        [$label, , $why] = $job->websiteState();

        return $label.': '.$why;
    }
}
