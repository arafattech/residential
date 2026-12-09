<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Http;

/**
 * Saving content tells the website to refresh its cache (App\Support\Frontend::revalidate: one POST with the tags).
 *
 *   $this->frontendListens();            a website address is set and every HTTP call is faked
 *   $this->assertSiteTold('projects');   exactly that tag was sent (several: assertSiteTold('layout', 'pages'))
 */
trait WatchesRevalidation
{
    protected function frontendListens(): void
    {
        config(['services.frontend.url' => 'https://site.test', 'services.frontend.revalidate_secret' => 'secret']);
        Http::fake();
    }

    protected function assertSiteTold(string ...$tags): void
    {
        Http::assertSent(fn ($request) => $request->url() === 'https://site.test/api/revalidate' && $request['tags'] === $tags);
    }

    protected function assertSiteNotTold(): void
    {
        Http::assertNothingSent();
    }
}
