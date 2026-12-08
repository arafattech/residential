<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardRange;
use App\Models\Customer;
use App\Models\FormSubmission;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\NewsPost;
use App\Models\Project;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Website and company numbers (admins). */
class SiteStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected int|array|null $columns = 3;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin']);
    }

    protected function getHeading(): ?string
    {
        return 'Website · '.DashboardRange::resolve($this->pageFilters)['label'];
    }

    protected function getStats(): array
    {
        $r = DashboardRange::resolve($this->pageFilters);
        $in = fn ($q, string $col = 'created_at') => $q->whereBetween($col, [$r['from'], $r['to']]);
        $before = fn ($q, string $col = 'created_at') => $r['prev_from'] ? $q->whereBetween($col, [$r['prev_from'], $r['prev_to']])->count() : null;

        $forms = $in(FormSubmission::query())->count();
        [$formsText, $formsIcon, $formsColor] = DashboardRange::trend($forms, $before(FormSubmission::query()));
        $apps = $in(JobApplication::query())->count();
        [$appsText, $appsIcon, $appsColor] = DashboardRange::trend($apps, $before(JobApplication::query()));
        $customers = $in(Customer::query())->count();
        [$custText, $custIcon, $custColor] = DashboardRange::trend($customers, $before(Customer::query()));

        $published = Project::published()->count();

        return [
            Stat::make('Form submissions', $forms)->description($formsText)->descriptionIcon($formsIcon ?: null)->color($formsColor)
                ->chart(DashboardRange::series(FormSubmission::query(), 'created_at', $r)['data']),
            Stat::make('Job applications', $apps)->description($appsText)->descriptionIcon($appsIcon ?: null)->color($appsColor)
                ->chart(DashboardRange::series(JobApplication::query(), 'created_at', $r)['data']),
            Stat::make('New customers', $customers)->description($custText)->descriptionIcon($custIcon ?: null)->color($custColor),
            Stat::make('Projects on the website', $published)->description(Project::published()->where('sold_out', true)->count().' sold out · '.Project::published()->where('is_featured', true)->count().' featured'),
            Stat::make('News published', $in(NewsPost::query()->where('is_published', true), 'published_at')->count())->description(NewsPost::query()->where('is_published', true)->count().' on the website in total'),
            Stat::make('Open jobs', JobListing::query()->where('is_open', true)->count())->description('Careers page, right now'),
        ];
    }
}
