<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Media;

/** Generic CMS page: title, SEO, free-form data and blocks (images resolved to API image objects). */
class PageController extends Controller
{
    public function show(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();

        return response()->json([
            'slug' => $page->slug,
            'type' => $page->type,
            'title' => $page->title,
            'data' => $this->resolve($page->data ?? []),
            'blocks' => $this->resolve($page->blocks ?? []),
            'seo' => [
                'title' => $page->seo_title ?: $page->title,
                'description' => $page->seo_description,
                'image' => Media::image($page->og_image),
            ],
            'updated_at' => $page->updated_at?->toIso8601String(),
        ]);
    }

    private function resolve(mixed $v): mixed
    {
        if (! is_array($v)) {
            return $v;
        }
        if (Media::isImage($v)) {
            return Media::image($v);
        }

        return array_map(fn ($x) => $this->resolve($x), $v);
    }
}
