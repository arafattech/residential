<?php

namespace Tests\Feature\Api;

use App\Models\FormSubmission;
use App\Models\JobApplication;
use App\Models\JobDepartment;
use App\Models\JobListing;
use App\Models\Lead;
use App\Models\Location;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Support\DuplicateLead;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** One e-mail address, one enquiry: a second one from the same address is refused, whichever public form it came from. */
class DuplicateLeadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->withoutMiddleware(ThrottleRequests::class); // the per-IP throttle is not what is tested here

        $status = ProjectStatus::create(['name' => 'Ongoing', 'slug' => 'ongoing', 'sort_order' => 1]);
        $loc = Location::create(['name' => 'Gulshan', 'slug' => 'gulshan', 'sort_order' => 1]);
        foreach (['test-tower' => 'Test Tower', 'other-tower' => 'Other Tower'] as $slug => $name) {
            Project::create(['location_id' => $loc->id, 'name' => $name, 'slug' => $slug, 'status_id' => $status->id, 'layout' => 'platinum', 'is_published' => true, 'address' => 'Road 1', 'sections' => []]);
        }
        $dept = JobDepartment::create(['slug' => 'engineering', 'name' => 'Engineering']);
        foreach (['site-engineer' => 'Site Engineer', 'architect' => 'Architect'] as $slug => $position) {
            JobListing::create(['slug' => $slug, 'position' => $position, 'department_id' => $dept->id, 'is_open' => true, 'deadline' => now()->addMonth(), 'description' => '<p>x</p>', 'published_at' => now()->subDay()]);
        }
    }

    private function contact(array $over = [])
    {
        return $this->postJson('/api/v1/forms/contact/submit', $over + ['name' => 'Rafi', 'email' => 'rafi@example.com', 'phone' => '01700000000', 'message' => 'I want a flat']);
    }

    public function test_a_second_contact_form_from_the_same_e_mail_is_refused_next_to_the_e_mail_field_whatever_the_message(): void
    {
        $this->contact()->assertCreated();

        $this->contact(['message' => 'A completely different message'])
            ->assertStatus(422)->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'You have already contacted us with this email address. Our team will get back to you soon.');
        $this->assertSame(1, Lead::count());
        $this->assertSame(1, FormSubmission::count());
    }

    public function test_capitals_are_ignored_and_so_are_the_dots_and_plus_tag_of_a_gmail_address(): void
    {
        $this->contact(['email' => 'rafi@example.com'])->assertCreated();
        $this->contact(['email' => 'RAFI@Example.com'])->assertStatus(422);

        $this->contact(['email' => 'arafat.dev@gmail.com'])->assertCreated();
        foreach (['arafatdev@gmail.com', 'ARAFAT.DEV+shop@gmail.com', 'a.r.a.f.a.t.d.e.v@googlemail.com'] as $alias) {
            $this->contact(['email' => $alias])->assertStatus(422)->assertJsonValidationErrors(['email']);
        }
        $this->assertSame(2, Lead::count());
    }

    public function test_dots_and_plus_tags_mean_nothing_outside_gmail(): void
    {
        $this->contact(['email' => 'a.b@example.com'])->assertCreated();
        $this->contact(['email' => 'ab@example.com'])->assertCreated();
        $this->contact(['email' => 'a.b+x@example.com'])->assertCreated();
        $this->assertSame(3, Lead::count());
    }

    public function test_another_e_mail_is_a_new_enquiry_and_so_is_the_same_one_after_the_window(): void
    {
        $this->contact()->assertCreated();
        $this->contact(['email' => 'someone.else@example.com'])->assertCreated();

        $this->travel(DuplicateLead::DAYS + 1)->days();
        $this->contact()->assertCreated();
        $this->assertSame(3, Lead::count());
    }

    public function test_the_same_e_mail_just_inside_the_window_is_still_refused(): void
    {
        $this->contact()->assertCreated();
        $this->travel(DuplicateLead::DAYS - 1)->days();
        $this->contact()->assertStatus(422);
    }

    public function test_a_lead_of_another_kind_or_one_added_by_the_team_does_not_count(): void
    {
        $this->contact()->assertCreated();
        $this->postJson('/api/v1/projects/test-tower/inquiry', ['name' => 'Rafi', 'phone' => '01700000000', 'email' => 'rafi@example.com'])->assertCreated();

        Lead::create(['type' => 'contact', 'name' => 'By hand', 'email' => 'by.hand@example.com', 'source' => 'manual', 'status' => 'new']);
        $this->contact(['email' => 'by.hand@example.com'])->assertCreated();
    }

    public function test_project_inquiry_is_once_per_project_and_falls_back_to_the_phone_number(): void
    {
        $send = fn (string $slug, array $over = []) => $this->postJson("/api/v1/projects/$slug/inquiry", $over + ['name' => 'Rafi', 'phone' => '01700000000', 'message' => 'Price?']);

        $send('test-tower')->assertCreated();
        $send('test-tower', ['message' => 'Other words'])->assertStatus(422)->assertJsonValidationErrors(['phone']); // no e-mail: the phone number is compared
        $send('other-tower')->assertCreated();                                                                      // another project is fine
        $send('test-tower', ['phone' => '01800000000'])->assertCreated();                                            // another phone
        $this->assertSame(3, Lead::count());

        $mail = fn (string $slug) => $send($slug, ['phone' => '01900000000', 'email' => 'Rafi@Example.com']);
        $mail('test-tower')->assertCreated();
        $mail('test-tower')->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_a_job_can_be_applied_for_once_per_e_mail_and_the_second_cv_is_not_saved(): void
    {
        $send = fn (string $slug) => $this->post("/api/v1/jobs/$slug/apply", [
            'name' => 'Rafi', 'email' => 'rafi@example.com', 'phone' => '01700000000',
            'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $send('site-engineer')->assertCreated();
        $send('site-engineer')->assertStatus(422)->assertJsonPath('errors.email.0', 'You have already applied for this position with this email address. Our team will get back to you soon.');
        $this->assertSame(1, Lead::count());
        $this->assertSame(1, JobApplication::count());
        $this->assertCount(1, Storage::disk('local')->allFiles('cvs'), 'the second CV must not be saved');

        $send('architect')->assertCreated(); // the same person may apply for another job
        $this->assertSame(2, JobApplication::count());
    }

    public function test_a_form_without_any_e_mail_or_phone_is_never_refused(): void
    {
        DuplicateLead::refuse(DuplicateLead::recent('contact'), null, null, 'contacted us');
        DuplicateLead::refuse(DuplicateLead::recent('contact'), '  ', '', 'contacted us');
        $this->assertTrue(true);
    }
}
