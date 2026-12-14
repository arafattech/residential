<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\MenuItem;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Data for sitemap.xml, robots.txt and the redirect list. Cached; the Next.js site builds the files. */
class SeoController extends Controller
{
    public const DEFAULT_ROBOTS = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\nDisallow: /preview\n";

    /** GET /api/v1/seo/sitemap */
    public function sitemap()
    {
        $iso = fn ($d) => $d?->toIso8601String();
        $img = fn ($v) => ($p = is_array($v) ? ($v['path'] ?? null) : (is_string($v) ? $v : null)) ? Storage::disk('public')->url($p) : null;

        $pages = Page::live()->whereNotIn('slug', ['home'])->get(['path', 'type', 'blocks', 'og_image', 'updated_at'])
            ->filter(fn ($p) => $p->type !== 'blog_index' && ($p->type !== 'basic' || (! empty($p->blocks) && isset($p->blocks[0]['data']))))
            ->map(fn ($p) => ['path' => '/'.$p->path, 'lastmod' => $iso($p->updated_at), 'image' => $img($p->og_image)])->values();

        $projects = Project::published()->orderBy('sort_order')->get(['slug', 'name', 'thumbnail', 'og_image', 'updated_at'])
            ->map(fn ($p) => ['path' => '/projects/'.$p->slug, 'lastmod' => $iso($p->updated_at), 'image' => $img($p->og_image) ?: $img($p->thumbnail), 'title' => $p->name])->values();

        $news = NewsPost::where('is_published', true)->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->whereIn('kind', ['news', 'event'])->orderByDesc('published_at')->get(['slug', 'title', 'header_image', 'og_image', 'published_at', 'updated_at'])
            ->map(fn ($p) => ['path' => '/news-events/'.$p->slug, 'lastmod' => $iso($p->updated_at ?? $p->published_at), 'image' => $img($p->og_image) ?: $img($p->header_image), 'title' => $p->title])->values();

        $jobs = JobListing::where('is_open', true)
            ->where(fn ($w) => $w->whereNull('deadline')->orWhere('deadline', '>=', now()->toDateString()))
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->get(['slug', 'updated_at'])->map(fn ($j) => ['path' => '/career/'.$j->slug, 'lastmod' => $iso($j->updated_at)])->values();

        $locations = Location::whereIn('id', Project::published()->select('location_id'))->orderBy('sort_order')->get(['slug', 'updated_at'])
            ->map(fn ($l) => ['path' => '/projects/location/'.$l->slug, 'lastmod' => $iso($l->updated_at)])->values();

        return response()->json([
            'home' => ['path' => '/', 'lastmod' => $iso(Page::where('slug', 'home')->first()?->updated_at)],
            'pages' => $pages, 'projects' => $projects, 'news' => $news, 'jobs' => $jobs, 'locations' => $locations,
        ]);
    }

    /**
     * GET /api/v1/seo/paths: every address that exists (detail pages included), as a flat list.
     * The Next.js proxy uses it to answer unknown addresses with a real 404 status.
     */
    public function paths()
    {
        $paths = Cache::remember('site.paths', 60, function () {
            $pages = Page::live()->whereNotIn('slug', ['home'])->whereNotNull('blocks')->get(['path', 'blocks'])
                ->filter(fn ($p) => ! empty($p->blocks) && isset($p->blocks[0]['data']))->map(fn ($p) => '/'.$p->path)->toBase();
            $projects = Project::published()->pluck('slug')->map(fn ($s) => '/projects/'.$s);
            $news = NewsPost::where('is_published', true)->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()))->pluck('slug')->map(fn ($s) => '/news-events/'.$s);
            $jobs = JobListing::where('is_open', true)
                ->where(fn ($w) => $w->whereNull('deadline')->orWhere('deadline', '>=', now()->toDateString()))
                ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()))->pluck('slug')->map(fn ($s) => '/career/'.$s);
            $locations = Location::whereIn('id', Project::published()->select('location_id'))->pluck('slug')->map(fn ($s) => '/projects/location/'.$s);

            $brochure = collect(BrochureController::path() ? ['/brochure'] : []); // the Brochure page exists only while a PDF is uploaded

            return $pages->merge($projects)->merge($news)->merge($jobs)->merge($locations)->merge($brochure)->map(fn ($p) => strtolower($p))->unique()->values()->all();
        });

        return response()->json($paths);
    }

    /**
     * GET /api/v1/seo/off-paths: the addresses the menu has switched off ("/about-us/our-story").
     * The Next.js proxy answers 404 for them. The built-in pages (Projects, Careers ...) need this list: they are not
     * in the list above, the proxy lets them through, so only this tells it that one of them was switched off.
     */
    public function offPaths()
    {
        return response()->json(array_map(fn ($path) => '/'.$path, MenuItem::offPaths()));
    }

    /** GET /api/v1/seo/robots: plain text, editable in Site settings. */
    public function robots()
    {
        $custom = trim((string) (Setting::map()['robots_txt'] ?? ''));

        return response()->json(['text' => $custom !== '' ? $custom."\n" : self::DEFAULT_ROBOTS, 'custom' => $custom !== '']);
    }

    /** GET /api/v1/redirects: active redirects, from => {to, status}. */
    public function redirects()
    {
        $rows = Cache::remember('site.redirects', 300, fn () => Redirect::where('is_active', true)->get(['from_path', 'to_url', 'status_code'])
            ->map(fn ($r) => ['from' => $r->from_path, 'to' => $r->to_url, 'status' => (int) $r->status_code])->values()->all());

        return response()->json($rows);
    }
}
