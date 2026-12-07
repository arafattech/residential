<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\TeamMember;
use App\Support\Html;
use App\Support\Media;

/** Generic CMS page: title, SEO, free-form data and blocks (images resolved to API image objects, rich text cleaned). */
class PageController extends Controller
{
    private const RICH = ['text', 'left', 'right', 'bio', 'quote'];

    /** GET /api/v1/pages/{path}  (path may contain slashes, e.g. about-us/our-story) */
    public function show(string $path)
    {
        $page = Page::where('path', trim($path, '/'))->where('is_published', true)->firstOrFail();

        $blocks = collect($page->blocks ?? [])->filter(fn ($b) => ($b['data']['is_hidden'] ?? false) !== true)->map(fn ($b) => isset($b['data'])
            ? ['id' => $b['id'] ?? null, 'type' => $b['type'], 'data' => $this->block($b['type'], $b['data'])]
            : null)->filter()->values();

        $parent = str_contains($page->path, '/') ? Page::where('path', dirname($page->path))->value('title') : null;
        $first = collect($page->blocks ?? [])->firstWhere('type', 'richtext')['data']['text'] ?? '';

        return response()->json([
            'slug' => $page->slug,
            'path' => $page->path,
            'type' => $page->type,
            'title' => $page->title,
            'parent' => $parent,
            'data' => $this->resolve($page->data ?? []),
            'blocks' => $blocks,
            'seo' => [
                'title' => $page->seo_title ?: ($parent ? $page->title.' | '.$parent : $page->title),
                'description' => $page->seo_description ?: ($first ? \Illuminate\Support\Str::limit(Html::text($first), 160) : null),
                'image' => Media::image($page->og_image) ?? Media::image(collect($page->blocks ?? [])->firstWhere('type', 'banner')['data']['image'] ?? null),
            ],
            'updated_at' => $page->updated_at?->toIso8601String(),
        ]);
    }

    /** GET /api/v1/pages-paths: pages built from blocks (static params and sitemap). */
    public function paths()
    {
        $rows = Page::where('is_published', true)->whereNotIn('slug', ['home', 'projects'])->whereNotNull('blocks')->get(['path', 'blocks', 'updated_at'])
            ->filter(fn ($p) => ! empty($p->blocks) && isset($p->blocks[0]['data']))
            ->map(fn ($p) => ['path' => $p->path, 'updated_at' => $p->updated_at?->toIso8601String()])->values();

        return response()->json($rows);
    }

    private function block(string $type, array $d): array
    {
        if ($type === 'team') {
            $members = TeamMember::where('is_published', true)->where('group', $d['group'] ?? '')->orderBy('is_featured', 'desc')->orderBy('sort_order')->get();
            $card = fn (TeamMember $m) => [
                'id' => $m->id, 'name' => $m->name, 'title' => $m->designation,
                'image' => Media::image($m->image, $m->name), 'bio' => Html::clean($m->bio),
            ];
            $featured = $members->firstWhere('is_featured', true);
            $d['featured'] = $featured ? $card($featured) : null;
            $d['members'] = $members->reject(fn ($m) => $featured && $m->id === $featured->id)->map($card)->values()->all();

            return $d;
        }

        return $type === 'heading' ? $this->resolve($d, false) : $this->resolve($d);
    }

    private function resolve(mixed $v, bool $rich = true): mixed
    {
        if (! is_array($v)) {
            return $v;
        }
        if (Media::isImage($v)) {
            return Media::image($v);
        }
        $out = [];
        foreach ($v as $k => $x) {
            $out[$k] = ($rich && in_array($k, self::RICH, true) && is_string($x)) ? Html::clean($x) : $this->resolve($x, $rich);
        }

        return $out;
    }
}
