<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Project;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/** GET /api/v1/home: the home page blocks with images, videos and project references resolved. */
class HomeController extends Controller
{
    public function show(): JsonResponse
    {
        $page = Page::where('slug', 'home')->where('is_published', true)->firstOrFail();

        $blocks = collect($page->blocks ?? [])
            ->filter(fn ($b) => ($b['data']['is_hidden'] ?? false) !== true) // sections switched off in the admin
            ->map(fn ($b) => ['id' => $b['id'] ?? null, 'type' => $b['type'], 'data' => $this->block($b['type'], $b['data'] ?? [])])
            ->values();

        return response()->json([
            'title' => $page->title,
            'seo' => [
                'title' => $page->seo_title,
                'description' => $page->seo_description,
                'image' => Media::image($page->og_image),
            ],
            'blocks' => $blocks,
            'updated_at' => $page->updated_at?->toIso8601String(),
        ]);
    }

    private function block(string $type, array $d): array
    {
        if ($type === 'featured_projects') {
            $slugs = collect($d['items'] ?? [])->pluck('project')->filter()->all();
            $projects = Project::published()->with(['status', 'location'])->whereIn('slug', $slugs)->get()->keyBy('slug');
            $d['items'] = collect($d['items'] ?? [])->map(function ($i) use ($projects) {
                $p = $projects->get($i['project'] ?? '');
                if (! $p) {
                    return null;
                }
                $banner = collect($p->sections ?? [])->firstWhere('type', 'banner')['data']['image'] ?? null;

                return [
                    'slug' => $p->slug,
                    'name' => $p->name,
                    'address' => $p->address,
                    'type' => $p->project_type,
                    'status' => $p->status?->name,
                    'image' => Media::image($i['background_image'] ?? $banner ?? $p->thumbnail, $p->name),
                    'mobile_image' => Media::image($i['mobile_image'] ?? $p->thumbnail, $p->name),
                    'video_url' => $this->file($i['video_file'] ?? null),
                    'video_poster' => Media::image($i['video_poster'] ?? null, ''),
                ];
            })->filter()->values()->all();

            return $d;
        }

        return $this->resolve($d);
    }

    private function resolve(mixed $v): mixed
    {
        if (! is_array($v)) {
            return $v;
        }
        if (Media::isImage($v)) {
            return Media::image($v);
        }
        $out = [];
        foreach ($v as $k => $x) {
            if ($k === 'video_file') {
                $out['video_url'] = $this->file($x);

                continue;
            }
            $out[$k] = $this->resolve($x);
        }

        return $out;
    }

    private function file(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }
}
