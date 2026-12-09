<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\Stat;
use App\Admin\Dashboard\Widget;
use App\Admin\Support\DashboardRange;
use App\Models\Customer;
use App\Models\FormSubmission;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\NewsPost;
use App\Models\Project;
use App\Models\User;

/** Website and company numbers (admins). */
class SiteStats extends Widget
{
    protected int $sort = 2;

    public function visibleTo(?User $user): bool
    {
        return $this->seesOverview($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        [$forms, $formsBefore] = $this->inPeriod(FormSubmission::query(), 'created_at', $range);
        [$apps, $appsBefore] = $this->inPeriod(JobApplication::query(), 'created_at', $range);
        [$customers, $customersBefore] = $this->inPeriod(Customer::query(), 'created_at', $range);

        $projects = $this->counts(Project::published(), [
            'published' => [null, []],
            'sold_out' => ['sold_out = 1', []],
            'featured' => ['is_featured = 1', []],
        ]);
        $news = $this->counts(NewsPost::query()->where('is_published', true), [
            'in_period' => ['published_at between ? and ?', $range->bounds()],
            'total' => [null, []],
        ]);

        return [
            'title' => 'Website · '.$range->label,
            'stats' => [
                Stat::make('Form submissions', $forms)->trend(DashboardRange::trend($forms, $formsBefore))
                    ->chart($range->series(FormSubmission::query(), 'created_at')['data']),
                Stat::make('Job applications', $apps)->trend(DashboardRange::trend($apps, $appsBefore))
                    ->chart($range->series(JobApplication::query(), 'created_at')['data']),
                Stat::make('New customers', $customers)->trend(DashboardRange::trend($customers, $customersBefore)),
                Stat::make('Projects on the website', $projects['published'])->description($projects['sold_out'].' sold out · '.$projects['featured'].' featured'),
                Stat::make('News published', $news['in_period'])->description($news['total'].' on the website in total'),
                Stat::make('Open jobs', JobListing::query()->where('is_open', true)->count())->description('Careers page, right now'),
            ],
        ];
    }
}
