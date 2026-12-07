<?php

namespace App\Console\Commands;

use App\Models\JobDepartment;
use App\Models\JobListing;
use App\Models\JobType;
use App\Models\Location;
use App\Models\MediaAsset;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the Shanta Holdings content (Wagtail API) into our own database.
 * Resumable: raw JSON and images are cached on disk and skipped when present.
 */
class ShantaImport extends Command
{
    protected $signature = 'shanta:import
        {--skip-images : Do not download images (paths stay empty, remote URL is kept)}
        {--fresh : Empty the imported tables first}';

    protected $description = 'Import Shanta CMS content (pages, projects, team, news, jobs) and images';

    private const CMS = 'https://cms.shantaholdings.com';

    private string $cache;

    /** @var array<int,array> wagtail image id => asset info (path,url,title,width,height) */
    private array $images = [];

    /** @var array<int,int> ids to download */
    private array $imageIds = [];

    private array $report = [];

    public function handle(): int
    {
        $this->cache = storage_path('app/import/cms');
        File::ensureDirectoryExists($this->cache.'/detail');

        if ($this->option('fresh')) {
            $this->freshen();
        }

        $pages = $this->fetchPageList();
        $details = $this->fetchDetails($pages);

        $this->collectImageIds($details);
        $this->fetchImageMeta();
        if (! $this->option('skip-images')) {
            $this->downloadImages();
        }

        $this->importLookups($details);
        $this->importProjects($details, $pages);
        $this->importPages($details);
        $this->importTeam($details);
        $this->importNews($details);
        $this->importJobs($details);
        $this->seedSettings();

        $this->printReport();

        return self::SUCCESS;
    }

    // ------------------------------------------------------------------ fetch

    private function fetchPageList(): array
    {
        $file = $this->cache.'/page_list.json';
        if (File::exists($file)) {
            return json_decode(File::get($file), true);
        }
        $items = [];
        $offset = 0;
        do {
            $res = Http::timeout(60)->retry(3, 500)->get(self::CMS.'/api/v2/pages/', ['limit' => 100, 'offset' => $offset])->json();
            foreach ($res['items'] as $it) {
                $items[] = ['id' => $it['id'], 'type' => $it['meta']['type']];
            }
            $offset += 100;
        } while ($offset < $res['meta']['total_count']);
        File::put($file, json_encode($items));
        $this->info('Page list: '.count($items));

        return $items;
    }

    /** @return array<int,array> id => detail json */
    private function fetchDetails(array $pages): array
    {
        $todo = [];
        foreach ($pages as $p) {
            if (! File::exists($this->cache.'/detail/'.$p['id'].'.json')) {
                $todo[] = $p['id'];
            }
        }
        $this->info('Fetching '.count($todo).' page details...');
        foreach (array_chunk($todo, 10) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn ($id) => $pool->as((string) $id)->timeout(60)->get(self::CMS."/api/v2/pages/$id/"),
                $chunk
            ));
            foreach ($responses as $id => $res) {
                if ($res instanceof \Illuminate\Http\Client\Response && $res->ok()) {
                    File::put($this->cache."/detail/$id.json", $res->body());
                } else {
                    $this->warn("Failed page $id");
                }
            }
        }
        $out = [];
        foreach ($pages as $i => $p) {
            $f = $this->cache.'/detail/'.$p['id'].'.json';
            if (File::exists($f)) {
                $d = json_decode(File::get($f), true);
                $d['_order'] = $i;
                $out[$p['id']] = $d;
            }
        }

        return $out;
    }

    private function collectImageIds(array $details): void
    {
        $walk = function ($v) use (&$walk) {
            if (is_array($v)) {
                if ($this->isImage($v)) {
                    $this->imageIds[$v['id']] = $v['id'];
                    $this->images[$v['id']]['alt'] = $this->images[$v['id']]['alt'] ?? ($v['alt'] ?? null);
                    $this->images[$v['id']]['width'] = $v['width'] ?? null;
                    $this->images[$v['id']]['height'] = $v['height'] ?? null;

                    return;
                }
                foreach ($v as $x) {
                    $walk($x);
                }
            }
        };
        foreach ($details as $d) {
            $walk($d);
        }
        $this->info('Unique images referenced: '.count($this->imageIds));
    }

    private function fetchImageMeta(): void
    {
        $file = $this->cache.'/images_meta.json';
        if (File::exists($file)) {
            $meta = json_decode(File::get($file), true);
        } else {
            $meta = [];
            $offset = 0;
            do {
                $res = Http::timeout(60)->retry(3, 500)->get(self::CMS.'/api/v2/images/', ['limit' => 100, 'offset' => $offset])->json();
                foreach ($res['items'] as $it) {
                    $meta[$it['id']] = [
                        'title' => $it['title'] ?? null,
                        'download_url' => $it['meta']['download_url'] ?? null,
                        'width' => $it['width'] ?? null,
                        'height' => $it['height'] ?? null,
                    ];
                }
                $offset += 100;
            } while ($offset < $res['meta']['total_count']);
            File::put($file, json_encode($meta));
        }
        foreach ($this->imageIds as $id) {
            $m = $meta[$id] ?? null;
            $this->images[$id]['title'] = $m['title'] ?? null;
            $this->images[$id]['source'] = $m && $m['download_url'] ? self::CMS.$m['download_url'] : null;
            $this->images[$id]['width'] = $m['width'] ?? $this->images[$id]['width'];
            $this->images[$id]['height'] = $m['height'] ?? $this->images[$id]['height'];
            $this->images[$id]['path'] = null;
        }
    }

    private function downloadImages(): void
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('cms/images');
        $todo = [];
        foreach ($this->imageIds as $id) {
            $src = $this->images[$id]['source'];
            if (! $src) {
                continue;
            }
            $rel = 'cms/images/'.$id.'-'.$this->safeName(basename(parse_url($src, PHP_URL_PATH)));
            $this->images[$id]['path'] = $rel;
            if ($disk->exists($rel) && $disk->size($rel) > 0) {
                continue;
            }
            $todo[$id] = [$src, $rel];
        }
        $this->info('Downloading '.count($todo).' images (rest already on disk)...');
        $bar = $this->output->createProgressBar(count($todo));
        foreach (array_chunk($todo, 8, true) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $disk) {
                $reqs = [];
                foreach ($chunk as $id => [$src, $rel]) {
                    $reqs[] = $pool->as((string) $id)->timeout(180)->sink($disk->path($rel).'.part')->get($src);
                }

                return $reqs;
            });
            foreach ($chunk as $id => [$src, $rel]) {
                $res = $responses[(string) $id] ?? null;
                $part = $disk->path($rel).'.part';
                if ($res instanceof \Illuminate\Http\Client\Response && $res->ok() && File::exists($part) && filesize($part) > 0) {
                    File::move($part, $disk->path($rel));
                } else {
                    @unlink($part);
                    $this->images[$id]['path'] = null;
                    $this->report['image_failed'][] = $id;
                }
                $bar->advance();
            }
        }
        $bar->finish();
        $this->newLine();

        // registry table
        foreach ($this->imageIds as $id) {
            $im = $this->images[$id];
            MediaAsset::updateOrCreate(['wagtail_id' => $id], [
                'title' => $im['title'], 'alt' => $im['alt'], 'path' => $im['path'],
                'source_url' => $im['source'], 'width' => $im['width'], 'height' => $im['height'],
                'bytes' => $im['path'] && $disk->exists($im['path']) ? $disk->size($im['path']) : null,
            ]);
        }
    }

    // ------------------------------------------------------------ transforms

    private function isImage($v): bool
    {
        return is_array($v) && isset($v['id'], $v['renditions']) && is_array($v['renditions']);
    }

    private function safeName(string $n): string
    {
        return preg_replace('/[^A-Za-z0-9._-]+/', '_', $n);
    }

    private function img(?array $v): ?array
    {
        if (! $v || ! $this->isImage($v)) {
            return null;
        }
        $im = $this->images[$v['id']] ?? [];

        return [
            'id' => $v['id'],
            'path' => $im['path'] ?? null,
            'url' => $im['source'] ?? null,
            'alt' => $v['alt'] ?? null,
            'width' => $v['width'] ?? null,
            'height' => $v['height'] ?? null,
        ];
    }

    /** Recursively convert CMS values: images -> local refs, /media urls -> absolute, /home links -> site links. */
    private function clean($v, ?string $key = null)
    {
        if (is_array($v)) {
            if ($this->isImage($v)) {
                return $this->img($v);
            }
            $out = [];
            foreach ($v as $k => $x) {
                $out[$k] = $this->clean($x, is_string($k) ? $k : $key);
            }

            return $out;
        }
        if (is_string($v)) {
            if (str_starts_with($v, '/media/')) {
                return self::CMS.$v;
            }
            if (in_array($key, ['detail_url', 'url'], true) && str_starts_with($v, '/home/')) {
                return substr($v, 5);
            }
            if (str_contains($v, '="/media/')) {
                $v = str_replace(['src="/media/', 'href="/media/'], ['src="'.self::CMS.'/media/', 'href="'.self::CMS.'/media/'], $v);
            }

            return $v;
        }

        return $v;
    }

    private function path(array $d): string
    {
        $p = trim((string) parse_url($d['meta']['html_url'] ?? '', PHP_URL_PATH), '/');

        return $p === '' ? 'home' : $p;
    }

    private function ofType(array $details, string $suffix): array
    {
        return array_values(array_filter($details, fn ($d) => str_ends_with($d['meta']['type'], '.'.$suffix)));
    }

    // --------------------------------------------------------------- importers

    private function freshen(): void
    {
        foreach (['projects', 'pages', 'team_members', 'news_posts', 'jobs_listings', 'job_departments', 'job_types', 'locations', 'project_statuses', 'media_assets'] as $t) {
            \DB::table($t)->delete();
        }
        $this->warn('Imported tables emptied.');
    }

    private function importLookups(array $details): void
    {
        $idx = $this->ofType($details, 'ProjectsIndexPage')[0] ?? null;
        $crit = $idx['filter_criteria'] ?? [];
        foreach (($crit['locality'] ?? []) as $i => $l) {
            Location::updateOrCreate(['wagtail_id' => $l['id']], ['name' => $l['name'], 'slug' => Str::slug($l['name']), 'sort_order' => $i]);
        }
        $order = ['Ongoing' => 0, 'Upcoming' => 1, 'Completed' => 2];
        foreach (($crit['status'] ?? []) as $s) {
            ProjectStatus::updateOrCreate(['wagtail_id' => $s['id']], ['name' => $s['name'], 'slug' => Str::slug($s['name']), 'sort_order' => $order[$s['name']] ?? 9]);
        }
        $ji = $this->ofType($details, 'JobIndexPage')[0] ?? null;
        foreach (($ji['departments'] ?? []) as $i => $dep) {
            JobDepartment::updateOrCreate(['wagtail_id' => $dep['id']], ['name' => $dep['name'], 'slug' => Str::slug($dep['name']), 'sort_order' => $i]);
        }
        foreach (($ji['job_types'] ?? []) as $jt) {
            JobType::updateOrCreate(['wagtail_id' => $jt['id']], ['name' => $jt['name']]);
        }
    }

    private function importProjects(array $details, array $pages): void
    {
        $n = 0;
        foreach ($details as $d) {
            $type = $d['meta']['type'];
            if (! str_ends_with($type, 'Project') || str_ends_with($type, 'IndexPage')) {
                continue;
            }
            $layout = strtolower(str_replace(['projects.', 'Project'], '', $type));
            $status = $d['status']['id'] ?? null;
            $loc = $d['locality']['id'] ?? null;
            Project::updateOrCreate(['wagtail_id' => $d['id']], [
                'slug' => $d['meta']['slug'],
                'name' => $d['title'],
                'layout' => $layout,
                'project_type' => $d['project_type'] ?? 'residential',
                'status_id' => $status ? ProjectStatus::where('wagtail_id', $status)->value('id') : null,
                'location_id' => $loc ? Location::where('wagtail_id', $loc)->value('id') : null,
                'address' => $d['location'] ?? null,
                'lat' => $d['lat'] ?? null,
                'lng' => $d['lng'] ?? null,
                'land_orientation' => $d['land_orientation'] ?? null,
                'land_area' => $d['land_area'] ?? null,
                'orientation' => $d['orientation'] ?? null,
                'front_road' => $d['front_road'] ?? null,
                'number_of_stories' => $d['number_of_stories'] ?? null,
                'number_of_basements' => $d['number_of_basements'] ?? null,
                'number_of_car_parking' => $d['number_of_car_parking'] ?? null,
                'floor_area' => $d['floor_area'] ?? null,
                'architect' => $d['architect'] ?? null,
                'structural_consultant' => $d['structural_consultant'] ?? null,
                'mep_consultant' => $d['mep_consultant'] ?? null,
                'description' => $this->clean($d['description'] ?? null),
                'thumbnail' => $this->img($d['thumbnail_image'] ?? null),
                'og_image' => $this->img($d['opengraph_image'] ?? null),
                'microsite_link' => $d['microsite_link'] ?? null,
                'sold_out' => (bool) ($d['sold_out'] ?? false),
                'is_published' => true,
                'sort_order' => $d['_order'],
                'sections' => \App\Support\ProjectSections::canonicalize($this->clean($d['body'] ?? [])),
                'seo_title' => $d['meta']['seo_title'] ?: null,
                'seo_description' => $d['meta']['search_description'] ?: null,
                'published_at' => $d['meta']['first_published_at'] ?? null,
            ]);
            $n++;
        }
        $this->report['projects'] = $n;
    }

    private function importPages(array $details): void
    {
        $skip = ['meta', 'id', 'title', 'body', 'opengraph_image', 'additional_json_ld', 'last_published_at', 'skip_in_menu'];
        $typeMap = [
            'BasicPage' => 'basic', 'HomePage' => 'home', 'TeamIndexPage' => 'team_index', 'ProjectsIndexPage' => 'projects_index',
            'JobIndexPage' => 'jobs_index', 'NewsEventIndexPage' => 'news_index', 'BlogIndexPage' => 'blog_index',
        ];
        $n = 0;
        foreach ($details as $d) {
            $cls = Str::afterLast($d['meta']['type'], '.');
            if (! isset($typeMap[$cls])) {
                continue;
            }
            $data = [];
            foreach ($d as $k => $v) {
                if (! in_array($k, $skip, true) && $k !== '_order') {
                    $data[$k] = $this->clean($v, $k);
                }
            }
            Page::updateOrCreate(['wagtail_id' => $d['id']], [
                'slug' => $d['meta']['slug'],
                'path' => $this->path($d),
                'type' => $typeMap[$cls],
                'title' => $d['title'],
                'blocks' => is_array($d['body'] ?? null)
                    ? $this->pageBlocks($cls, $this->clean($d['body']))
                    : null,
                'data' => $data ?: null,
                'seo_title' => $d['meta']['seo_title'] ?: null,
                'seo_description' => $d['meta']['search_description'] ?: null,
                'og_image' => $this->img($d['opengraph_image'] ?? null),
                'published_at' => $d['meta']['first_published_at'] ?? null,
            ]);
            $n++;
        }
        $this->report['pages'] = $n;
    }

    private function importTeam(array $details): void
    {
        $idx = $this->ofType($details, 'TeamIndexPage')[0] ?? null;
        $bySlug = [];
        foreach ($this->ofType($details, 'TeamMemberDetailsPage') as $m) {
            $bySlug[$m['meta']['slug']] = $m;
        }
        $order = 0;
        $n = 0;
        foreach (($idx['body'] ?? []) as $block) {
            if ($block['type'] !== 'team_members') {
                continue;
            }
            $v = $block['value'];
            $group = str_contains(strtolower($v['title'] ?? ''), 'board') ? 'board' : 'senior';
            $list = [];
            if (! empty($v['featured_member'])) {
                $list[] = [$v['featured_member'], true];
            }
            foreach (($v['members'] ?? []) as $m) {
                $list[] = [$m, false];
            }
            foreach ($list as [$m, $featured]) {
                $slug = basename(rtrim($m['detail_url'] ?? '', '/'));
                $d = $bySlug[$slug] ?? null;
                TeamMember::updateOrCreate(['slug' => $slug], [
                    'wagtail_id' => $d['id'] ?? null,
                    'name' => $d['name'] ?? $m['name'],
                    'designation' => $d['designation'] ?? $m['designation'],
                    'group' => $group,
                    'image' => $this->img($d['image'] ?? null) ?? $this->img($m['image'] ?? null),
                    'bio' => $this->clean($d['bio_info'] ?? $m['bio_info'] ?? null),
                    'is_featured' => $featured,
                    'sort_order' => $order++,
                ]);
                $n++;
            }
        }
        $this->report['team'] = $n;
    }

    private function importNews(array $details): void
    {
        $n = 0;
        foreach ($details as $d) {
            $cls = Str::afterLast($d['meta']['type'], '.');
            if (! in_array($cls, ['NewsEventDetailsPage', 'BlogDetailsPage'], true)) {
                continue;
            }
            $kind = $cls === 'BlogDetailsPage' ? 'blog' : strtolower($d['news_event_type'] ?? 'news');
            NewsPost::updateOrCreate(['wagtail_id' => $d['id']], [
                'slug' => $d['meta']['slug'],
                'title' => $d['title'],
                'kind' => $kind,
                'header_image' => $this->img($d['header_image'] ?? null),
                'body' => $this->clean(is_string($d['body'] ?? null) ? $d['body'] : null),
                'extras' => $this->clean(['others' => $d['others'] ?? null]),
                'seo_title' => $d['meta']['seo_title'] ?: null,
                'seo_description' => $d['meta']['search_description'] ?: null,
                'og_image' => $this->img($d['opengraph_image'] ?? null),
                'published_at' => $d['meta']['first_published_at'] ?? null,
            ]);
            $n++;
        }
        $this->report['news'] = $n;
    }

    private function importJobs(array $details): void
    {
        $n = 0;
        foreach ($this->ofType($details, 'JobDetailsPage') as $d) {
            $dep = isset($d['department']['id']) ? JobDepartment::where('wagtail_id', $d['department']['id'])->value('id') : null;
            $jt = isset($d['job_type']['id']) ? JobType::where('wagtail_id', $d['job_type']['id'])->value('id') : null;
            JobListing::updateOrCreate(['wagtail_id' => $d['id']], [
                'slug' => $d['meta']['slug'],
                'position' => $d['position'] ?? $d['title'],
                'location' => $d['location'] ?? null,
                'department_id' => $dep,
                'job_type_id' => $jt,
                'level' => $d['level'] ?? null,
                'deadline' => $d['deadline'] ?? null,
                'description' => $this->clean($d['job_description'] ?? null),
                'is_open' => ! empty($d['deadline']) ? $d['deadline'] >= now()->toDateString() : true,
                'published_at' => $d['meta']['first_published_at'] ?? null,
            ]);
            $n++;
        }
        $this->report['jobs'] = $n;
    }

    /** Contact details from the public site. Tracking IDs (GTM, GA4, pixels) are deliberately NOT copied. */
    private function seedSettings(): void
    {
        $rows = [
            ['contact', 'site_name', 'Shanta Holdings'],
            ['contact', 'tagline', 'setting standards'],
            ['contact', 'hotline', '16634'],
            ['contact', 'sales_phone', '+88 01678666444'],
            ['contact', 'email', 'info@shantaholdings.com'],
            ['contact', 'land_email', 'land@shantaholdings.com'],
            ['contact', 'whatsapp', '8801678666444'],
            ['contact', 'address', 'Shanta Forum, East Tower, Level 20-22, 187-188/B, Bir Uttam Mir Shawkat Sarak Tejgaon, Dhaka 1208.'],
            ['footer', 'copyright', '© 2026. Shanta Holdings Ltd. All Rights Reserved.'],
            ['social', 'facebook', 'https://www.facebook.com/shantaholdings/'],
            ['social', 'instagram', 'https://www.instagram.com/shantaholdings/'],
            ['social', 'youtube', 'https://www.youtube.com/c/ShantaHoldingsLtd'],
            ['social', 'linkedin', 'https://bd.linkedin.com/company/shanta-properties-limited'],
            ['social', 'tiktok', 'https://www.tiktok.com/@shantaholdings'],
            ['analytics', 'gtm_id', ''],
            ['analytics', 'ga4_id', ''],
            ['analytics', 'meta_pixel_id', ''],
            ['analytics', 'clarity_id', ''],
        ];
        foreach ($rows as [$g, $k, $v]) {
            Setting::updateOrCreate(['key' => $k], ['group' => $g, 'value' => $v]);
        }
    }

    private function printReport(): void
    {
        $this->newLine();
        $this->info('=== Import report ===');
        $counts = [
            'locations' => Location::count(),
            'project_statuses' => ProjectStatus::count(),
            'projects' => Project::count(),
            'projects ongoing' => Project::whereHas('status', fn ($q) => $q->where('slug', 'ongoing'))->count(),
            'projects upcoming' => Project::whereHas('status', fn ($q) => $q->where('slug', 'upcoming'))->count(),
            'projects completed' => Project::whereHas('status', fn ($q) => $q->where('slug', 'completed'))->count(),
            'pages' => Page::count(),
            'team_members' => TeamMember::count(),
            'news_posts' => NewsPost::count(),
            'job_departments' => JobDepartment::count(),
            'jobs' => JobListing::count(),
            'settings' => Setting::count(),
            'media_assets' => MediaAsset::count(),
        ];
        foreach ($counts as $k => $v) {
            $this->line(str_pad($k, 20).$v);
        }
        $failed = $this->report['image_failed'] ?? [];
        $this->line(str_pad('images failed', 20).count($failed).($failed ? ' ids: '.implode(',', array_slice($failed, 0, 20)) : ''));
    }

    /** Home and the About-style pages are stored in the canonical block shape; other pages stay raw until their phase. */
    private function pageBlocks(string $cls, array $blocks): array
    {
        if ($cls === 'HomePage') {
            return \App\Support\HomeBlocks::canonicalize($blocks);
        }

        return \App\Support\CmsBlocks::canConvert($blocks) ? \App\Support\CmsBlocks::canonicalize($blocks) : $blocks;
    }
}
