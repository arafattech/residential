<?php

namespace Tests\Feature;

use App\Filament\Resources\JobListings\Pages\CreateJobListing;
use App\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use App\Filament\Resources\NewsPosts\Pages\EditNewsPost;
use App\Models\JobApplication;
use App\Models\JobDepartment;
use App\Models\JobListing;
use App\Models\NewsPost;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase7Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('Super Admin');
        $this->actingAs($u);

        return $u;
    }

    private function job(array $o = []): JobListing
    {
        $d = JobDepartment::firstOrCreate(['slug' => 'engineering'], ['name' => 'Engineering']);

        return JobListing::create($o + ['slug' => 'site-engineer', 'position' => 'Site Engineer', 'department_id' => $d->id, 'is_open' => true,
            'deadline' => now()->addMonth(), 'description' => '<p>Build things.</p>', 'published_at' => now()->subDay()]);
    }

    public function test_news_list_filters_by_kind_and_hides_blog_in_all(): void
    {
        NewsPost::create(['slug' => 'a-news', 'title' => 'A news', 'kind' => 'news', 'published_at' => now()->subDay()]);
        NewsPost::create(['slug' => 'an-event', 'title' => 'An event', 'kind' => 'event', 'published_at' => now()->subDays(2)]);
        NewsPost::create(['slug' => 'a-blog', 'title' => 'A blog', 'kind' => 'blog', 'published_at' => now()->subDays(3)]);
        NewsPost::create(['slug' => 'future', 'title' => 'Future', 'kind' => 'news', 'published_at' => now()->addDay()]);
        NewsPost::create(['slug' => 'draft', 'title' => 'Draft', 'kind' => 'news', 'is_published' => false, 'published_at' => now()->subDay()]);

        $all = $this->getJson('/api/v1/news')->assertOk()->json('data');
        $this->assertSame(['a-news', 'an-event'], array_column($all, 'slug'));
        $events = $this->getJson('/api/v1/news?kind=event')->json('data');
        $this->assertSame(['an-event'], array_column($events, 'slug'));
        $this->getJson('/api/v1/news/draft')->assertNotFound();
    }

    public function test_news_detail_cleans_body_and_turns_long_headings_into_paragraphs(): void
    {
        $long = str_repeat('word ', 40);
        NewsPost::create(['slug' => 'x', 'title' => 'X', 'kind' => 'news', 'published_at' => now(),
            'body' => '<h4 onclick="x()">Source</h4><h4>'.$long.'</h4><script>alert(1)</script>',
            'extras' => ['gallery' => [['path' => 'cms/images/none.jpg']]]]);
        $r = $this->getJson('/api/v1/news/x')->assertOk();
        $this->assertStringContainsString('<h4>Source</h4>', $r->json('body'));
        $this->assertStringContainsString('<p>'.trim($long), $r->json('body'));
        $this->assertStringNotContainsString('onclick', $r->json('body'));
        $this->assertCount(1, $r->json('gallery'));
    }

    public function test_jobs_list_only_open_and_not_expired_and_filters_department(): void
    {
        $this->job();
        $this->job(['slug' => 'closed', 'position' => 'Closed', 'is_open' => false]);
        $this->job(['slug' => 'old', 'position' => 'Old', 'deadline' => now()->subDay()]);
        $this->job(['slug' => 'fin', 'position' => 'Accountant', 'department_id' => JobDepartment::create(['slug' => 'finance', 'name' => 'Finance'])->id]);

        $all = $this->getJson('/api/v1/jobs')->assertOk()->json();
        $this->assertSame(['fin', 'site-engineer'], collect($all['data'])->pluck('slug')->sort()->values()->all());
        $this->assertCount(2, $all['departments']);
        $this->assertSame(['site-engineer'], collect($this->getJson('/api/v1/jobs?department=engineering')->json('data'))->pluck('slug')->all());
        $this->getJson('/api/v1/jobs/closed')->assertNotFound();
    }

    public function test_apply_stores_private_cv_application_and_lead(): void
    {
        Storage::fake('local');
        $this->job();

        $this->post('/api/v1/jobs/site-engineer/apply', [
            'name' => 'Rahim', 'email' => 'rahim@example.com', 'phone' => '01700000000', 'message' => 'Hello',
            'cv' => UploadedFile::fake()->create('my cv.pdf', 200, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $app = JobApplication::first();
        $this->assertSame('Site Engineer', $app->job_title);
        Storage::disk('local')->assertExists($app->cv_path);
        $this->assertDatabaseHas('leads', ['id' => $app->lead_id, 'type' => 'career', 'name' => 'Rahim']);
    }

    public function test_apply_rejects_bad_file_missing_fields_and_honeypot(): void
    {
        Storage::fake('local');
        $this->job();
        $h = ['Accept' => 'application/json'];

        $this->post('/api/v1/jobs/site-engineer/apply', ['name' => 'A', 'email' => 'a@b.co', 'phone' => '1', 'cv' => UploadedFile::fake()->create('x.exe', 10)], $h)->assertStatus(422);
        $this->post('/api/v1/jobs/site-engineer/apply', ['name' => 'A'], $h)->assertStatus(422);
        $this->post('/api/v1/jobs/site-engineer/apply', ['website' => 'spam.com', 'name' => 'A', 'email' => 'a@b.co', 'phone' => '1'], $h)->assertCreated();
        $this->assertSame(0, JobApplication::count());
    }

    public function test_cv_download_needs_login(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('cvs/a.pdf', 'pdf');
        $job = $this->job();
        $app = JobApplication::create(['job_listing_id' => $job->id, 'name' => 'A', 'email' => 'a@b.co', 'cv_path' => 'cvs/a.pdf', 'cv_name' => 'a.pdf']);

        $this->get("/admin/job-applications/{$app->id}/cv")->assertRedirect();
        $this->admin();
        $this->get("/admin/job-applications/{$app->id}/cv")->assertOk();
    }

    public function test_admin_can_create_news_post_and_job(): void
    {
        $this->admin();

        Livewire::test(CreateNewsPost::class)
            ->fillForm(['title' => 'Hello World', 'slug' => 'hello-world', 'kind' => 'event', 'body' => '<p>Hi</p>', 'is_published' => true])
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame('event', NewsPost::where('slug', 'hello-world')->value('kind'));

        $d = JobDepartment::create(['slug' => 'hr', 'name' => 'HR']);
        Livewire::test(CreateJobListing::class)
            ->fillForm(['position' => 'HR Officer', 'slug' => 'hr-officer', 'department_id' => $d->id, 'description' => '<p>x</p>', 'is_open' => true])
            ->call('create')->assertHasNoFormErrors();
        $this->assertTrue(JobListing::where('slug', 'hr-officer')->exists());

        $n = NewsPost::first();
        Livewire::test(EditNewsPost::class, ['record' => $n->getRouteKey()])->assertSuccessful();
    }

    public function test_admin_list_pages_render(): void
    {
        $this->admin();
        foreach (['news-posts', 'job-listings', 'job-departments', 'job-applications'] as $r) {
            $this->get("/admin/$r")->assertOk();
        }
    }
}
