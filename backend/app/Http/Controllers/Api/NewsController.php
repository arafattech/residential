<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use App\Support\Html;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** News & events: paged list (All / News / Event) and detail. */
class NewsController extends Controller
{
    private const KINDS = ['news', 'event', 'blog'];

    /** GET /api/v1/news?kind=news|event&page=1 */
    public function index(Request $request)
    {
        $v = $request->validate(['kind' => 'nullable|in:news,event,blog', 'page' => 'nullable|integer|min:1', 'per_page' => 'nullable|integer|min:1|max:48']);

        $q = NewsPost::query()->where('is_published', true)
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->orderByDesc('published_at')->orderByDesc('id');
        // "All" shows news and events; blog posts only when asked for.
        isset($v['kind']) ? $q->where('kind', $v['kind']) : $q->whereIn('kind', ['news', 'event']);

        $page = $q->paginate($v['per_page'] ?? 12);

        return response()->json([
            'data' => $page->getCollection()->map(fn (NewsPost $p) => $this->card($p))->values(),
            'meta' => ['page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** GET /api/v1/news/{slug} */
    public function show(string $slug)
    {
        $p = NewsPost::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $body = $this->body($p->body);
        $gallery = collect($p->extras['gallery'] ?? [])->map(fn ($i) => Media::image($i, $p->title))->filter()->values();
        $header = Media::image($p->header_image, $p->title);

        return response()->json($this->card($p) + [
            'body' => $body,
            'gallery' => $gallery,
            'seo' => [
                'title' => $p->seo_title ?: $p->title,
                'description' => $p->seo_description ?: Str::limit(Html::text($body), 160),
                'image' => Media::image($p->og_image) ?? $header,
            ],
            'updated_at' => $p->updated_at?->toIso8601String(),
        ]);
    }

    /** GET /api/v1/news-slugs: static params and sitemap. */
    public function slugs()
    {
        return response()->json(NewsPost::where('is_published', true)->orderByDesc('published_at')
            ->get(['slug', 'updated_at'])->map(fn ($p) => ['slug' => $p->slug, 'updated_at' => $p->updated_at?->toIso8601String()]));
    }

    private function card(NewsPost $p): array
    {
        return [
            'slug' => $p->slug,
            'title' => $p->title,
            'kind' => in_array($p->kind, self::KINDS, true) ? $p->kind : 'news',
            'date' => $p->published_at?->toIso8601String(),
            'image' => Media::image($p->header_image, $p->title),
        ];
    }

    /** Old posts keep long paragraphs inside heading tags; show those as paragraphs. */
    private function body(?string $html): string
    {
        $html = preg_replace_callback('#<(h[2-5])(\s[^>]*)?>(.*?)</\1>#is', function ($m) {
            return mb_strlen(strip_tags($m[3])) > 110 ? '<p>'.$m[3].'</p>' : $m[0];
        }, (string) $html);

        return Html::clean($html);
    }
}
