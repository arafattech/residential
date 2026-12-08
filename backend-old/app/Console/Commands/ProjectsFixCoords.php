<?php

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;

class ProjectsFixCoords extends Command
{
    protected $signature = 'projects:fix-coords';

    protected $description = 'Fix project map coordinates that fall outside Dhaka using the Google Maps link of the Location block';

    public function handle(): int
    {
        $fixed = 0;
        $left = [];
        Project::query()->each(function (Project $p) use (&$fixed, &$left) {
            $ok = $p->lat && $p->lng && $p->lat > 23.5 && $p->lat < 24.1 && $p->lng > 90.2 && $p->lng < 90.6;
            if ($ok) {
                return;
            }
            $url = collect($p->sections ?? [])->firstWhere('type', 'location')['data']['button_url'] ?? '';
            $c = null;
            if (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $url, $m) || preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $m) || preg_match('/[?&]q=(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $m)) {
                $c = [(float) $m[1], (float) $m[2]];
            }
            if ($c && $c[0] > 23.5 && $c[0] < 24.1 && $c[1] > 90.2 && $c[1] < 90.6) {
                $p->lat = $c[0];
                $p->lng = $c[1];
                $p->saveQuietly();
                $fixed++;
            } else {
                $p->lat = $p->lng = null;
                $p->saveQuietly();
                $left[] = $p->slug;
            }
        });
        $this->info("$fixed fixed. Without a usable position (not shown on the map): ".implode(', ', $left));

        return self::SUCCESS;
    }
}
