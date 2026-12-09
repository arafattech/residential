<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\TableWidget;
use App\Admin\Support\DashboardRange;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Support\Str;

class LatestApplications extends TableWidget
{
    protected int $sort = 10;

    protected string $span = 'twothirds';

    public function visibleTo(?User $user): bool
    {
        return $this->seesOverview($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $applications = $this->paginate(
            JobApplication::query()->select(['id', 'name', 'job_title', 'email', 'status', 'created_at'])
                ->whereBetween('created_at', $range->bounds())
                ->latest()->orderByDesc('id')
        )->through(fn (JobApplication $a) => [
            'received' => $a->created_at,
            'name' => $a->name,
            'job' => $a->job_title,
            'email' => $a->email,
            'status' => Str::headline((string) $a->status),
            'url' => $this->editUrl('job-applications', $a->id),
        ]);

        return ['title' => 'Job applications in this period', 'rows' => $applications, 'widget' => $this];
    }
}
