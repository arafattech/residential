<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Support\ProjectSections;
use Illuminate\Console\Command;

class ProjectsCanonicalize extends Command
{
    protected $signature = 'projects:canonicalize';

    protected $description = 'Convert imported project sections to the canonical block shape used by the admin and API (safe to re-run)';

    public function handle(): int
    {
        $n = 0;
        Project::query()->each(function (Project $p) use (&$n) {
            $new = ProjectSections::canonicalize($p->sections);
            if ($new != $p->sections) {
                $p->sections = $new;
                $p->saveQuietly();
                $n++;
            }
        });
        $this->info("$n projects converted.");

        return self::SUCCESS;
    }
}
