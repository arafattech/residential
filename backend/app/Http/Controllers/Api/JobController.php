<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobDepartment;
use App\Models\JobListing;
use App\Models\Lead;
use App\Support\DuplicateLead;
use App\Support\Html;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Careers: open jobs, departments, and CV applications (the CV is stored privately, only admins can open it). */
class JobController extends Controller
{
    /** GET /api/v1/jobs?department=slug */
    public function index(Request $request)
    {
        $q = $this->open()->with(['department', 'type'])->orderByDesc('published_at');
        if ($slug = $request->query('department')) {
            $q->whereHas('department', fn ($d) => $d->where('slug', $slug));
        }

        return response()->json([
            'departments' => JobDepartment::orderBy('sort_order')->orderBy('name')->get(['name', 'slug']),
            'data' => $q->get()->map(fn (JobListing $j) => $this->card($j))->values(),
        ]);
    }

    /** GET /api/v1/jobs/{slug} */
    public function show(string $slug)
    {
        $j = $this->open()->with(['department', 'type'])->where('slug', $slug)->firstOrFail();
        $desc = Html::clean($j->description);

        return response()->json($this->card($j) + [
            'description' => $desc,
            'seo' => ['title' => $j->position.' | Careers', 'description' => Str::limit(Html::text($desc), 160)],
            'updated_at' => $j->updated_at?->toIso8601String(),
        ]);
    }

    /** GET /api/v1/jobs-slugs */
    public function slugs()
    {
        return response()->json($this->open()->get(['slug', 'updated_at'])->map(fn ($j) => ['slug' => $j->slug, 'updated_at' => $j->updated_at?->toIso8601String()]));
    }

    /** POST /api/v1/jobs/{slug}/apply  (multipart: name, email, phone, message, cv) */
    public function apply(Request $request, string $slug)
    {
        $job = $this->open()->where('slug', $slug)->firstOrFail();

        // honeypot: real people leave this empty
        if ($request->filled('website')) {
            Log::warning('Honeypot field was filled, submission dropped', ['form' => 'job-application:'.$slug, 'ip' => $request->ip(), 'agent' => Str::limit((string) $request->userAgent(), 100, ''), 'value' => Str::limit((string) $request->input('website'), 80, '')]);

            return response()->json(['ok' => true], 201);
        }
        Turnstile::check($request);
        $v = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'phone' => 'required|string|max:40',
            'message' => 'nullable|string|max:3000',
            'cv' => 'required|file|mimes:pdf,doc,docx|max:5120',
        ]);

        // one application per e-mail address for this job (another job is fine); checked before the CV is saved
        DuplicateLead::refuse(JobApplication::query()->where('job_listing_id', $job->id)->where('created_at', '>=', DuplicateLead::since()), $v['email'], $v['phone'], 'applied for this position');

        $note = trim($v['message'] ?? '');

        $file = $request->file('cv');
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'cv';
        $path = $file->storeAs('cvs/'.now()->format('Y/m'), Str::random(12).'-'.$name.'.'.$file->getClientOriginalExtension(), 'local');

        $lead = Lead::create([
            'type' => 'career',
            'name' => $v['name'],
            'email' => $v['email'],
            'phone' => $v['phone'],
            'message' => 'Applied for: '.$job->position.($note !== '' ? "\n\n".$note : ''),
            'source' => 'website',
            'status' => 'new',
            'page_url' => Str::limit((string) $request->headers->get('referer'), 490, '') ?: null,
            'ip' => $request->ip(),
        ]);
        JobApplication::create([
            'job_listing_id' => $job->id,
            'job_title' => $job->position,
            'name' => $v['name'],
            'email' => $v['email'],
            'phone' => $v['phone'],
            'message' => $note ?: null,
            'cv_path' => $path,
            'cv_name' => $file->getClientOriginalName(),
            'lead_id' => $lead->id,
            'ip' => $request->ip(),
        ]);

        return response()->json(['ok' => true], 201);
    }

    private function open()
    {
        return JobListing::query()->where('is_open', true)
            ->where(fn ($w) => $w->whereNull('deadline')->orWhere('deadline', '>=', now()->toDateString()))
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    private function card(JobListing $j): array
    {
        return [
            'slug' => $j->slug,
            'position' => $j->position,
            'department' => $j->department ? ['name' => $j->department->name, 'slug' => $j->department->slug] : null,
            'type' => $j->type?->name,
            'level' => $j->level,
            'location' => $j->location,
            'deadline' => $j->deadline?->toDateString(),
            'published_at' => $j->published_at?->toIso8601String(),
        ];
    }
}
