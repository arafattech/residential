<?php

namespace App\Console\Commands;

use App\Models\NewsPost;
use Illuminate\Console\Command;

class NewsCanonicalize extends Command
{
    protected $signature = 'news:canonicalize';

    protected $description = 'Move the old "events_slider" extras of news posts into extras.gallery (safe to re-run)';

    public function handle(): int
    {
        $n = 0;
        NewsPost::query()->each(function (NewsPost $p) use (&$n) {
            $extras = $p->extras ?? [];
            if (! isset($extras['others'])) {
                return;
            }
            $gallery = $extras['gallery'] ?? [];
            foreach ($extras['others'] as $o) {
                if (($o['type'] ?? '') === 'events_slider') {
                    foreach ($o['value']['slides'] ?? [] as $img) {
                        $gallery[] = $img;
                    }
                }
            }
            unset($extras['others']);
            $extras['gallery'] = array_values($gallery);
            $p->extras = $extras;
            $p->saveQuietly();
            $n++;
        });
        $this->info("{$n} posts updated");

        return self::SUCCESS;
    }
}
