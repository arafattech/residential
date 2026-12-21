<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Icon;
use App\Models\Lead;
use App\Models\Location;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Support\DuplicateLead;
use App\Support\Media;
use App\Support\ProjectSections;
use App\Support\Turnstile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    private const TYPES = ['residential' => 'Residential', 'commercial' => 'Commercial'];

    /** GET /api/v1/projects?status=&location=&type=&q=&page=&per_page= */
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'status' => 'nullable|string|max:40', 'location' => 'nullable|string|max:80', 'type' => 'nullable|string|max:20',
            'q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1', 'per_page' => 'nullable|integer|min:1|max:200',
        ]);

        $query = Project::published()->with(['status', 'location'])->orderBy('sort_order');
        if (! empty($v['status'])) {
            $query->whereHas('status', fn ($q) => $q->where('slug', Str::slug($v['status'])));
        }
        if (! empty($v['location'])) {
            $query->whereHas('location', fn ($q) => $q->where('slug', Str::slug($v['location'])));
        }
        if (! empty($v['type'])) {
            $query->where('project_type', strtolower($v['type']));
        }
        if (! empty($v['q'])) {
            $like = '%'.addcslashes($v['q'], '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('address', 'like', $like));
        }

        $page = $query->paginate($v['per_page'] ?? 20);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Project $p) => $this->card($p))->values(),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage()],
        ]);
    }

    /** GET /api/v1/projects/filters: options for the filter bar. */
    public function filters(): JsonResponse
    {
        $visible = Project::published();

        return response()->json([
            'statuses' => ProjectStatus::orderBy('sort_order')->get(['slug', 'name'])->values(),
            'locations' => Location::whereIn('id', (clone $visible)->select('location_id'))->orderBy('sort_order')->get(['slug', 'name'])->values(),
            'types' => collect(self::TYPES)->map(fn ($name, $slug) => ['slug' => $slug, 'name' => $name])->values(),
        ]);
    }

    /** GET /api/v1/projects-pins: map markers for every project with a position. */
    public function pins(): JsonResponse
    {
        $pins = Project::published()->with(['status', 'location'])->whereNotNull('lat')->whereNotNull('lng')->orderBy('sort_order')->get()
            ->map(fn (Project $p) => [
                'slug' => $p->slug, 'name' => $p->name, 'address' => $p->address, 'type' => $p->project_type,
                'status' => $p->status?->slug, 'location' => $p->location?->slug,
                'lat' => (float) $p->lat, 'lng' => (float) $p->lng,
                'image' => Media::image($p->thumbnail, $p->name),
            ])->values();

        return response()->json($pins);
    }

    /** GET /api/v1/projects-slugs: every public slug (static params, sitemap). */
    public function slugs(): JsonResponse
    {
        return response()->json(Project::published()->orderBy('sort_order')->get(['slug', 'updated_at'])->map(fn ($p) => [
            'slug' => $p->slug, 'updated_at' => $p->updated_at?->toIso8601String(),
        ])->values());
    }

    /** GET /api/v1/projects/{slug} */
    public function show(string $slug): JsonResponse
    {
        $p = Project::published()->with(['status', 'location'])->where('slug', $slug)->firstOrFail();

        $related = Project::published()->with(['status', 'location'])
            ->where('id', '!=', $p->id)->where('status_id', $p->status_id)->where('project_type', $p->project_type)
            ->orderByRaw('ABS(CAST(sort_order AS SIGNED) - ?)', [$p->sort_order])->limit(4)->get();

        $sections = $this->sections($p);
        $overview = collect($sections)->firstWhere('type', 'overview');
        $description = ($overview['data']['text'] ?? '') ?: ProjectSections::text($p->description ?? '');

        return response()->json([
            'id' => $p->id,
            'slug' => $p->slug,
            'name' => $p->name,
            'layout' => $p->layout,
            'type' => $p->project_type,
            'status' => $p->status ? ['slug' => $p->status->slug, 'name' => $p->status->name] : null,
            'location' => $p->location ? ['slug' => $p->location->slug, 'name' => $p->location->name] : null,
            'address' => $p->address,
            'lat' => $p->lat,
            'lng' => $p->lng,
            'microsite_url' => $p->microsite_link,
            'sold_out' => $p->sold_out,
            'description' => $description,
            'thumbnail' => Media::image($p->thumbnail, $p->name),
            'seo' => [
                'title' => $p->seo_title ?: trim($p->name.' | '.preg_replace('/^Plot\s+/i', '', (string) $p->address), ' |'),
                'description' => $p->seo_description ?: Str::limit($description, 160),
                'image' => Media::image($p->og_image ?: $p->thumbnail, $p->name),
            ],
            'sections' => $sections,
            'related' => $related->map(fn (Project $r) => $this->card($r))->values(),
            'updated_at' => $p->updated_at?->toIso8601String(),
        ]);
    }

    /** POST /api/v1/projects/{slug}/inquiry: the "Interested?" form. Creates a CRM lead. */
    public function inquiry(Request $request, string $slug): JsonResponse
    {
        $project = Project::published()->where('slug', $slug)->firstOrFail();

        // Honeypot: real visitors never fill this hidden field.
        if ($request->filled('website')) {
            Log::warning('Honeypot field was filled, submission dropped', ['form' => 'project-inquiry:'.$slug, 'ip' => $request->ip(), 'agent' => Str::limit((string) $request->userAgent(), 100, ''), 'value' => Str::limit((string) $request->input('website'), 80, '')]);

            return response()->json(['ok' => true]);
        }
        Turnstile::check($request);

        $v = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-()\s.]{6,30}$/'],
            'email' => 'nullable|email|max:160',
            'message' => 'nullable|string|max:2000',
            'page_url' => 'nullable|url|max:500',
        ]);

        // one e-mail address (or phone number, when there is no e-mail), one inquiry per project
        DuplicateLead::refuse(DuplicateLead::recent('project', $project->id), $v['email'] ?? null, $v['phone'], 'sent an inquiry about this project');

        $lead = Lead::create([
            'type' => 'project',
            'name' => $v['name'],
            'email' => $v['email'] ?? null,
            'phone' => $v['phone'],
            'message' => $v['message'] ?? null,
            'project_id' => $project->id,
            'source' => 'website',
            'status' => 'new',
            'page_url' => $v['page_url'] ?? null,
            'ip' => $request->ip(),
        ]);
        \App\Support\LeadNotifier::notify($lead, null, [['Project', $project->name], ['Name', $lead->name], ['Phone', $lead->phone], ['Email', $lead->email], ['Message', $lead->message]]);

        return response()->json(['ok' => true], 201);
    }

    /** Short version used on cards (list page, related projects). */
    private function card(Project $p): array
    {
        return [
            'slug' => $p->slug,
            'name' => $p->name,
            'address' => $p->address,
            'type' => $p->project_type,
            'sold_out' => $p->sold_out,
            'status' => $p->status ? ['slug' => $p->status->slug, 'name' => $p->status->name] : null,
            'location' => $p->location ? ['slug' => $p->location->slug, 'name' => $p->location->name] : null,
            'image' => Media::image($p->thumbnail, $p->name.($p->address ? ', '.$p->address : '')),
        ];
    }

    /** Canonical sections with image paths turned into URLs and amenity icons joined to their SVG. */
    private function sections(Project $p): array
    {
        $icons = Icon::query()->pluck('svg', 'key');
        $name = $p->name;

        $resolve = function ($value, string $alt) use (&$resolve) {
            if (Media::isImage($value)) {
                return Media::image($value, $alt);
            }
            if (is_array($value)) {
                $out = [];
                $i = 0;
                foreach ($value as $k => $x) {
                    $i++;
                    $out[$k] = $resolve($x, is_int($k) ? "$alt $i" : $alt);
                }

                return $out;
            }

            return $value;
        };

        $out = [];
        foreach (ProjectSections::canonicalize($p->sections) as $s) {
            $d = $s['data'];
            $label = match ($s['type']) {
                'banner' => $name,
                'overview' => "$name at a glance",
                'amenities' => "$name amenities",
                'gallery' => "$name gallery image",
                'location' => "$name location map",
                default => $name,
            };
            foreach ($d as $k => $val) {
                $d[$k] = $resolve($val, in_array($k, ['small_image', 'floating_image'], true) ? "$name ".($d[$k.'_text'] ?? 'view') : $label);
            }
            if ($s['type'] === 'amenities') {
                $d['items'] = collect($d['items'] ?? [])->map(fn ($it) => [
                    'text' => $it['text'] ?? '', 'svg' => $icons[$it['icon'] ?? ''] ?? null,
                ])->values()->all();
            }
            $out[] = ['id' => $s['id'], 'type' => $s['type'], 'data' => $d];
        }

        return $out;
    }
}
