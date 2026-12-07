<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Support\HomeBlocks;
use Illuminate\Console\Command;

class HomeCanonicalize extends Command
{
    protected $signature = 'home:canonicalize {--download : download the home page videos (about 20 MB)}';

    protected $description = 'Convert the imported home page blocks to the canonical shape used by the admin and API (safe to re-run)';

    public function handle(): int
    {
        $page = Page::where('slug', 'home')->firstOrFail();
        $new = HomeBlocks::canonicalize($page->blocks, (bool) $this->option('download'));
        $page->blocks = $new;
        $page->saveQuietly();
        $this->info(count($new).' home blocks: '.collect($new)->pluck('type')->implode(', '));

        return self::SUCCESS;
    }
}
