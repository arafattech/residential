<?php

namespace Tests\Feature\Api;

use App\Models\JobApplication;
use App\Models\JobDepartment;
use App\Models\JobListing;
use App\Models\Lead;
use App\Models\Location;
use App\Models\Project;
use App\Models\ProjectStatus;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The Turnstile check on every public form: contact forms, project inquiry and job application. */
class TurnstileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        // the per-IP throttle (5 a minute, one counter for all forms) is not what is tested here
        $this->withoutMiddleware(ThrottleRequests::class);

        $status = ProjectStatus::create(['name' => 'Ongoing', 'slug' => 'ongoing', 'sort_order' => 1]);
        $loc = Location::create(['name' => 'Gulshan', 'slug' => 'gulshan', 'sort_order' => 1]);
        Project::create(['location_id' => $loc->id, 'name' => 'Test Tower', 'slug' => 'test-tower', 'status_id' => $status->id, 'layout' => 'platinum', 'is_published' => true, 'address' => 'Road 1', 'sections' => []]);
        $dept = JobDepartment::create(['slug' => 'engineering', 'name' => 'Engineering']);
        JobListing::create(['slug' => 'site-engineer', 'position' => 'Site Engineer', 'department_id' => $dept->id, 'is_open' => true, 'deadline' => now()->addMonth(), 'description' => '<p>x</p>', 'published_at' => now()->subDay()]);
    }

    /** every public form, as a closure that sends it with the given extra fields */
    private function forms(): array
    {
        $accept = ['Accept' => 'application/json'];

        return [
            'contact form' => fn (array $extra) => $this->postJson('/api/v1/forms/contact/submit', ['name' => 'A', 'email' => 'a@example.com', 'phone' => '01700000000', 'message' => 'Hi'] + $extra),
            'project inquiry' => fn (array $extra) => $this->postJson('/api/v1/projects/test-tower/inquiry', ['name' => 'A', 'phone' => '01700000000'] + $extra),
            'job application' => fn (array $extra) => $this->post('/api/v1/jobs/site-engineer/apply', ['name' => 'A', 'email' => 'a@example.com', 'phone' => '01700000000', 'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')] + $extra, $accept),
        ];
    }

    public function test_every_form_refuses_a_missing_or_wrong_token_and_accepts_a_good_one(): void
    {
        config(['services.turnstile.secret' => 'secret']);
        // Cloudflare says yes only to the token "good"
        Http::fake(['challenges.cloudflare.com/*' => fn ($r) => Http::response(['success' => $r['response'] === 'good'])]);

        foreach ($this->forms() as $name => $send) {
            $send([])->assertStatus(422)->assertJsonValidationErrors(['captcha']);          // no token
            $send(['captcha' => 'bad'])->assertStatus(422)->assertJsonValidationErrors(['captcha']); // Cloudflare says no
        }
        $this->assertSame(0, Lead::count(), 'a refused form must not create a lead');
        $this->assertSame(0, JobApplication::count());

        foreach ($this->forms() as $name => $send) {
            $this->assertContains($send(['captcha' => 'good'])->status(), [200, 201], "$name should accept a good token");
        }
        $this->assertSame(3, Lead::count());
    }

    public function test_the_token_and_the_visitor_ip_go_to_cloudflare(): void
    {
        config(['services.turnstile.secret' => 'the-secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->postJson('/api/v1/projects/test-tower/inquiry', ['name' => 'A', 'phone' => '01700000000', 'captcha' => 'tok-123'])->assertCreated();

        Http::assertSent(fn ($r) => $r->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $r['secret'] === 'the-secret' && $r['response'] === 'tok-123' && ! empty($r['remoteip']));
    }

    public function test_cloudflare_being_down_asks_to_try_again_and_is_not_a_server_error(): void
    {
        config(['services.turnstile.secret' => 'secret']);
        Http::fake(fn () => throw new ConnectionException('timeout'));

        foreach ($this->forms() as $send) {
            $send(['captcha' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['captcha']);
        }
    }

    public function test_nothing_is_checked_without_a_secret(): void
    {
        config(['services.turnstile.secret' => null]);
        Http::fake();

        foreach ($this->forms() as $send) {
            $this->assertContains($send([])->status(), [200, 201]);
        }
        Http::assertNothingSent();
    }

    public function test_the_honeypot_still_drops_a_bot_before_cloudflare_is_asked(): void
    {
        config(['services.turnstile.secret' => 'secret']);
        Http::fake();

        $this->postJson('/api/v1/projects/test-tower/inquiry', ['name' => 'Bot', 'phone' => '01700000000', 'website' => 'spam.example'])->assertStatus(200);
        Http::assertNothingSent();
        $this->assertSame(0, Lead::count());
    }
}
