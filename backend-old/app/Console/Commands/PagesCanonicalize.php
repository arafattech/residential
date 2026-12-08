<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Support\CmsBlocks;
use Illuminate\Console\Command;

class PagesCanonicalize extends Command
{
    protected $signature = 'pages:canonicalize';

    protected $description = 'Convert imported page blocks to the canonical shape used by the admin and API (safe to re-run; pages with unknown blocks are skipped)';

    public function handle(): int
    {
        Page::query()->where('slug', '!=', 'home')->whereNotNull('blocks')->each(function (Page $p) {
            if (! $p->blocks) {
                return;
            }
            if (! CmsBlocks::canConvert($p->blocks)) {
                $this->line("skipped {$p->path} (blocks not supported yet)");

                return;
            }
            $new = CmsBlocks::canonicalize($p->blocks);
            if ($new != $p->blocks) {
                $p->blocks = $new;
                $p->saveQuietly();
                $this->info("{$p->path}: ".count($new).' blocks');
            }
        });

        return self::SUCCESS;
    }
}
