<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Home page blocks. The importer stores the CMS blocks as [{type, value}]; the admin and the API use
 * [{id, type, data}] with these types: hero, intro, featured_projects, stats, projects_map, explore, businesses, connect.
 */
class HomeBlocks
{
    public const TYPES = ['hero', 'intro', 'featured_projects', 'stats', 'projects_map', 'explore', 'businesses', 'connect'];

    /** @param  bool  $download  fetch remote videos into storage/app/public/cms/videos */
    public static function canonicalize(?array $blocks, bool $download = false): array
    {
        $out = [];
        foreach ($blocks ?? [] as $b) {
            if (isset($b['data']) && isset($b['type'])) {
                $out[] = $b; // already canonical

                continue;
            }
            $v = $b['value'] ?? [];
            $data = match ($b['type'] ?? '') {
                'homepage_banner' => ['type' => 'hero', 'data' => [
                    'title' => $v['title'] ?? '',
                    'slides' => collect($v['slides'] ?? [])->map(fn ($s) => ['image' => $s['image'] ?? null])->filter(fn ($s) => $s['image'])->values()->all(),
                ]],
                'floating_image_with_video' => ['type' => 'intro', 'data' => [
                    'text' => $v['description'] ?? '',
                    'image' => $v['float_image'] ?? null,
                    'marquee' => collect(preg_split('/\s*[.·]\s+/', (string) ($v['title'] ?? '')))->map(fn ($t) => trim($t))->filter()->values()->all(),
                    ...self::video($v['content'] ?? [], $download),
                ]],
                'featured_projects_slider' => ['type' => 'featured_projects', 'data' => [
                    'title' => $v['title'] ?? 'Featured Projects',
                    'items' => collect($v['slides'] ?? [])->map(function ($s) use ($download) {
                        $pop = $s['pop_video']['video']['url'] ?? null;

                        return [
                            'project' => self::slugFrom($s['project']['detail_url'] ?? ''),
                            'background_image' => $s['background_image'] ?? null,
                            'mobile_image' => $s['background_image_mobile'] ?? null,
                            'video_file' => $pop ? self::fetchVideo($pop, $download) : null,
                            'video_poster' => $s['video_thumbnail'] ?? ($s['pop_video']['thumbnail'] ?? null),
                        ];
                    })->filter(fn ($i) => $i['project'])->values()->all(),
                ]],
                'statistics' => ['type' => 'stats', 'data' => [
                    'heading' => self::headingMarkup((string) ($v['title'] ?? '')),
                    'image' => $v['image'] ?? null,
                    'items' => collect($v['stats'] ?? [])->map(fn ($s) => [
                        'label' => $s['title'] ?? '', 'value' => (int) ($s['value'] ?? 0), 'prefix' => $s['prefix'] ?? '', 'suffix' => $s['suffix'] ?? '',
                    ])->values()->all(),
                ]],
                'city_map' => ['type' => 'projects_map', 'data' => ['title' => 'Projects']],
                'platinum_projects_slider' => ['type' => 'explore', 'data' => [
                    'title' => 'Explore',
                    'items' => collect($v['slides'] ?? [])->map(function ($s) use ($download) {
                        $vid = self::video($s['content'] ?? [], $download);
                        $image = collect($s['content'] ?? [])->firstWhere('type', 'image')['value'] ?? null;

                        return [
                            'title' => $s['title'] ?? '',
                            'url' => self::normalizeUrl($s['url'] ?? ''),
                            'image' => $image ?? ($vid['video_poster'] ?? null),
                            'video_file' => $vid['video_file'],
                            'vimeo_id' => $vid['vimeo_id'],
                        ];
                    })->values()->all(),
                ]],
                'business_projects_slider' => ['type' => 'businesses', 'data' => [
                    'title' => $v['title'] ?? 'Businesses',
                    'items' => collect($v['slides'] ?? [])->map(fn ($s) => [
                        'name' => $s['industry_name'] ?? '',
                        'image' => collect($s['content'] ?? [])->firstWhere('type', 'image')['value'] ?? null,
                        'companies' => collect($s['links'] ?? [])->map(fn ($l) => [
                            'label' => $l['label'] ?? '', 'url' => $l['link']['link'] ?? '',
                        ])->filter(fn ($l) => $l['label'])->values()->all(),
                    ])->values()->all(),
                ]],
                'connect' => ['type' => 'connect', 'data' => [
                    'title' => $v['title'] ?? "Let's Connect",
                    'image' => $v['image'] ?? null,
                    'links' => collect($v['page_links'] ?? [])->map(fn ($l) => [
                        'title' => $l['title'] ?? '', 'brief' => $l['brief'] ?? '', 'url' => self::normalizeUrl($l['detail_url'] ?? ''),
                    ])->values()->all(),
                ]],
                default => null,
            };
            if ($data) {
                $out[] = ['id' => (string) Str::uuid(), ...$data];
            }
        }

        return $out;
    }

    /** "<p>Witness, As We</p><p><b>Transform Your</b> Land</p>" -> lines with **bold** markers. */
    public static function headingMarkup(string $html): string
    {
        $html = preg_replace('#</p>\s*<p[^>]*>#i', "\n", $html);
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        $html = preg_replace('#<(b|strong)[^>]*>(.*?)</\1>#is', '**$2**', $html);

        return trim(html_entity_decode(strip_tags($html)));
    }

    public static function slugFrom(string $url): string
    {
        return preg_match('#/projects/([^/?\#]+)#', $url, $m) ? $m[1] : '';
    }

    /** Links to the old site become site-relative paths. */
    public static function normalizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        $url = preg_replace('#^https?://(www\.)?shantaholdings\.com#i', '', $url);
        $url = preg_replace('#^/projects/\?#', '/projects?', $url);
        if (str_starts_with($url, '/projects?')) {
            parse_str(substr($url, 10), $q);
            foreach (['status', 'location', 'type'] as $k) {
                if (isset($q[$k])) {
                    $q[$k] = Str::slug($q[$k]);
                }
            }

            return '/projects?'.http_build_query($q);
        }

        return $url === '' ? '' : (strlen($url) > 1 && str_starts_with($url, '/') ? rtrim($url, '/') : $url);
    }

    /** @return array{video_file: ?string, vimeo_id: ?string, video_poster: mixed} */
    private static function video(array $content, bool $download): array
    {
        $file = null;
        $vimeo = null;
        $poster = null;
        foreach ($content as $c) {
            if (($c['type'] ?? '') === 'video') {
                $url = $c['value']['video']['url'] ?? null;
                $file = $url ? self::fetchVideo($url, $download) : $file;
                $poster = $c['value']['thumbnail'] ?? $poster;
            } elseif (($c['type'] ?? '') === 'vimeo') {
                $vimeo = (string) ($c['value'] ?? '') ?: $vimeo;
            }
        }

        return ['video_file' => $file, 'vimeo_id' => $vimeo, 'video_poster' => $poster];
    }

    private static function fetchVideo(string $url, bool $download): ?string
    {
        $name = basename(parse_url($url, PHP_URL_PATH));
        $path = 'cms/videos/'.$name;
        if (! Storage::disk('public')->exists($path)) {
            if (! $download) {
                return $path; // file expected at this path once `home:canonicalize --download` ran
            }
            Storage::disk('public')->makeDirectory('cms/videos');
            $res = Http::timeout(180)->sink(Storage::disk('public')->path($path))->get($url);
            if (! $res->successful()) {
                @unlink(Storage::disk('public')->path($path));

                return null;
            }
        }

        return $path;
    }
}
