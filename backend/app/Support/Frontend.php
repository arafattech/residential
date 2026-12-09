<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Clears the API cache and tells the Next.js site to drop its cached copy, so admin edits show up at once. */
class Frontend
{
    /** @param  list<string>  $alsoTags  other parts of the site that change together with the layout */
    public static function layoutChanged(array $alsoTags = []): void
    {
        Cache::forget('site.settings');
        Cache::forget('site.layout');
        self::revalidate(['layout', ...$alsoTags]);
    }

    /** @param  list<string>  $tags */
    public static function revalidate(array $tags): void
    {
        Cache::forget('site.paths');
        $url = config('services.frontend.url');
        $secret = config('services.frontend.revalidate_secret');
        if (! $url || ! $secret) {
            return;
        }
        try {
            Http::connectTimeout(1)->timeout(3)
                ->withHeaders(['x-revalidate-secret' => $secret])
                ->post(rtrim($url, '/').'/api/revalidate', ['tags' => $tags]);
        } catch (Throwable $e) {
            report($e); // the site still refreshes itself within 60 seconds
        }
    }
}
