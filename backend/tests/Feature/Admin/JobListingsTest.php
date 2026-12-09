<?php

namespace Tests\Feature\Admin;

use App\Admin\Registry;
use App\Models\JobApplication;
use App\Models\JobDepartment;
use App\Models\JobListing;
use App\Models\JobType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** Job listings of the careers page (old Filament resource JobListingResource), plus who may open them. */
class JobListingsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function department(string $name = 'Engineering', string $slug = 'engineering'): JobDepartment
    {
        return JobDepartment::firstOrCreate(['slug' => $slug], ['name' => $name]);
    }

    private function job(array $attributes = []): JobListing
    {
        return JobListing::create($attributes + [
            'slug' => 'site-engineer', 'position' => 'Site Engineer', 'department_id' => $this->department()->id, 'is_open' => true,
            'deadline' => now()->addMonth(), 'description' => '<p>Build things.</p>', 'published_at' => now()->subDay(),
        ]);
    }

    /** What the browser posts for a new job. */
    private function form(array $attributes = []): array
    {
        return $attributes + [
            'position' => 'HR Officer', 'slug' => 'hr-officer', 'department_id' => $this->department('HR', 'hr')->id,
            'location' => 'Dhaka', 'is_open' => '1', 'description' => '<p>x</p>',
        ];
    }

    // ---- list ---------------------------------------------------------------------------------------------------

    public function test_the_list_shows_every_job_with_its_state_on_the_website(): void
    {
        $this->signInAs('Admin');
        $this->job(['job_type_id' => JobType::create(['name' => 'Full Time'])->id]);
        $this->job(['slug' => 'closed', 'position' => 'Closed job', 'is_open' => false]);
        $this->job(['slug' => 'old', 'position' => 'Old job', 'deadline' => now()->subDays(3)]);
        JobApplication::create(['job_listing_id' => JobListing::firstWhere('slug', 'site-engineer')->id, 'name' => 'A', 'email' => 'a@b.co', 'cv_path' => 'cvs/a.pdf']);

        $this->get('/admin/job-listings')
            ->assertOk()
            ->assertSee('Jobs') // the old menu label
            ->assertSee('Site Engineer')->assertSee('Full Time')->assertSee('Engineering')
            ->assertSee('Visible')->assertSee('Hidden')->assertSee('Deadline passed')
            ->assertSee('Switched off (Open is off).') // the reason is the tooltip of the badge
            ->assertSee('data-field="is_open"', false)
            ->assertSee('Applications');
    }

    public function test_the_list_is_searched_by_title_and_filtered_by_department(): void
    {
        $this->signInAs('Admin');
        $this->job();
        $this->job(['slug' => 'accountant', 'position' => 'Accountant', 'department_id' => $this->department('Finance', 'finance')->id]);

        $this->get('/admin/job-listings?search=Accountant')->assertSee('Accountant')->assertDontSee('Site Engineer');
        $this->get('/admin/job-listings?filters[department]='.$this->department('Finance', 'finance')->id)
            ->assertSee('Accountant')->assertDontSee('Site Engineer');
        $this->get('/admin/job-listings')->assertSee('Accountant')->assertSee('Site Engineer');
    }

    public function test_the_newest_published_job_comes_first(): void
    {
        $this->signInAs('Admin');
        $this->job(['slug' => 'older', 'position' => 'Older job', 'published_at' => now()->subDays(10)]);
        $this->job(['slug' => 'newer', 'position' => 'Newer job', 'published_at' => now()->subDay()]);

        $this->get('/admin/job-listings')->assertSeeInOrder(['Newer job', 'Older job']);
    }

    // ---- create / update / delete -------------------------------------------------------------------------------

    public function test_a_new_job_starts_with_the_old_defaults_and_the_website_note(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin/job-listings/create')
            ->assertOk()
            ->assertSee('New job listing')
            ->assertSee('value="Dhaka"', false) // location default
            ->assertSee('Visible: Shown on the Careers page.') // Open is on by default, no deadline
            ->assertSee('On the website now')
            ->assertSee('Application deadline')
            ->assertSee('The job disappears from the website after this day, even when Open is on. Leave empty for no deadline.')
            ->assertSee('Web address: /career/your-slug. Made from the name automatically; you can change it. Letters, numbers and dashes only.')
            ->assertSee('Open (visible on the website)');
    }

    public function test_an_admin_can_create_a_job(): void
    {
        $this->signInAs('Admin');
        $department = $this->department('HR', 'hr');

        $this->post('/admin/job-listings', $this->form([
            'department_id' => $department->id, 'level' => 'Mid-Level', 'deadline' => '2030-01-31', 'description' => '<p>Hire <b>people</b></p><script>alert(1)</script>',
        ]))->assertRedirect('/admin/job-listings');

        $job = JobListing::firstWhere('slug', 'hr-officer');
        $this->assertSame('HR Officer', $job->position);
        $this->assertSame($department->id, $job->department_id);
        $this->assertSame('Mid-Level', $job->level);
        $this->assertSame('Dhaka', $job->location);
        $this->assertSame('2030-01-31', $job->deadline->toDateString());
        $this->assertTrue($job->is_open);
        $this->assertStringNotContainsString('script', $job->description); // the editor text is cleaned
        $this->assertStringContainsString('<b>people</b>', $job->description);
        $this->get('/admin/job-listings')->assertSee('Job listing created.');
    }

    public function test_the_required_fields_and_the_slug_rules_are_checked(): void
    {
        $this->signInAs('Admin');
        $this->job(['slug' => 'taken']);

        $this->from('/admin/job-listings/create')->post('/admin/job-listings', ['location' => 'Dhaka'])
            ->assertRedirect('/admin/job-listings/create')
            ->assertSessionHasErrors(['position', 'slug', 'department_id']);

        $this->post('/admin/job-listings', $this->form(['slug' => 'taken']))->assertSessionHasErrors('slug');
        $this->post('/admin/job-listings', $this->form(['slug' => 'has space']))->assertSessionHasErrors('slug');
        $this->post('/admin/job-listings', $this->form(['position' => str_repeat('x', 191)]))->assertSessionHasErrors('position');
        $this->post('/admin/job-listings', $this->form(['location' => str_repeat('x', 121)]))->assertSessionHasErrors('location');
        $this->post('/admin/job-listings', $this->form(['level' => 'Wizard']))->assertSessionHasErrors('level');
        $this->post('/admin/job-listings', $this->form(['deadline' => 'not a date']))->assertSessionHasErrors('deadline');
        $this->post('/admin/job-listings', $this->form(['department_id' => 999]))->assertSessionHasErrors('department_id');
        $this->assertSame(1, JobListing::count());
    }

    public function test_a_job_is_updated_and_keeps_its_own_slug(): void
    {
        $this->signInAs('Content Editor');
        $job = $this->job();
        $other = $this->job(['slug' => 'other', 'position' => 'Other']);

        $this->get("/admin/job-listings/{$job->id}/edit")->assertOk()->assertSee('Site Engineer')->assertSee('Edit job listing');

        $this->put("/admin/job-listings/{$job->id}", $this->form(['position' => 'Lead Engineer', 'slug' => 'site-engineer', 'department_id' => $job->department_id, 'is_open' => '0']))
            ->assertRedirect('/admin/job-listings');
        $this->assertSame('Lead Engineer', $job->fresh()->position);
        $this->assertFalse($job->fresh()->is_open);
        $this->get('/admin/job-listings')->assertSee('Job listing saved.');

        $this->put("/admin/job-listings/{$job->id}", $this->form(['slug' => $other->slug, 'department_id' => $job->department_id]))->assertSessionHasErrors('slug');
    }

    public function test_changing_the_slug_of_a_job_leaves_a_redirect_from_the_old_address(): void
    {
        $this->signInAs('Admin');
        $job = $this->job();

        $this->put("/admin/job-listings/{$job->id}", $this->form(['slug' => 'senior-engineer', 'department_id' => $job->department_id]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('redirects', ['from_path' => '/career/site-engineer', 'to_url' => '/career/senior-engineer']);
    }

    public function test_an_old_level_that_is_not_in_the_list_is_kept_when_the_job_is_saved(): void
    {
        $this->signInAs('Admin');
        $job = $this->job(['level' => 'Entry-level']); // imported jobs spell it like this

        $this->get("/admin/job-listings/{$job->id}/edit")->assertSee('<option value="Entry-level" selected>Entry-level</option>', false);
        $this->put("/admin/job-listings/{$job->id}", $this->form(['slug' => 'site-engineer', 'department_id' => $job->department_id, 'level' => 'Entry-level']))->assertSessionHasNoErrors();
        $this->assertSame('Entry-level', $job->fresh()->level);

        // only this job's own value is offered, not a random one
        $this->get('/admin/job-listings/create')->assertDontSee('Entry-level');
    }

    public function test_a_new_job_type_can_be_typed_in_the_form(): void
    {
        $this->signInAs('Admin');
        $existing = JobType::create(['name' => 'Full Time']);

        $this->post('/admin/job-listings', $this->form(['job_type_id' => $existing->id, 'new_job_type' => 'Internship']))->assertSessionHasNoErrors();
        $job = JobListing::firstWhere('slug', 'hr-officer');
        $this->assertSame('Internship', $job->type->name);
        $this->assertSame(2, JobType::count());

        // a name that exists is reused, whatever the letter case
        $this->put("/admin/job-listings/{$job->id}", $this->form(['department_id' => $job->department_id, 'new_job_type' => 'full time']))->assertSessionHasNoErrors();
        $this->assertSame($existing->id, $job->fresh()->job_type_id);
        $this->assertSame(2, JobType::count());

        // nothing typed: the picked type stays
        $this->put("/admin/job-listings/{$job->id}", $this->form(['department_id' => $job->department_id, 'job_type_id' => $existing->id]))->assertSessionHasNoErrors();
        $this->assertSame($existing->id, $job->fresh()->job_type_id);
        $this->assertSame(2, JobType::count());
    }

    public function test_a_job_can_be_deleted_one_by_one_and_in_bulk(): void
    {
        $this->signInAs('Admin');
        $a = $this->job();
        $b = $this->job(['slug' => 'b', 'position' => 'B']);
        $c = $this->job(['slug' => 'c', 'position' => 'C']);

        $this->delete("/admin/job-listings/{$a->id}")->assertRedirect('/admin/job-listings');
        $this->assertNull(JobListing::find($a->id));
        $this->get('/admin/job-listings')->assertSee('Job listing deleted.');

        $this->post('/admin/job-listings/bulk-delete', ['ids' => [$b->id, $c->id]])->assertRedirect('/admin/job-listings');
        $this->assertSame(0, JobListing::count());
        $this->get('/admin/job-listings')->assertSee('2 job listings deleted.');
    }

    // ---- the Open switch -----------------------------------------------------------------------------------------

    public function test_the_open_switch_saves_and_reloads_the_page_so_the_state_badge_changes(): void
    {
        $this->signInAs('Admin');
        $job = $this->job(['is_open' => false]);

        $this->postJson("/admin/job-listings/{$job->id}/toggle", ['field' => 'is_open', 'value' => 1])
            ->assertOk()
            ->assertJson(['ok' => true, 'state' => true, 'reload' => true, 'toast' => null]);

        $this->assertTrue($job->fresh()->is_open);
        // it is visible: only the usual "saved" notice, shown after the reload
        $this->get('/admin/job-listings')->assertSee('Job listing saved.')->assertDontSee('Switched on, but still not on the website');
    }

    public function test_switching_on_a_job_whose_deadline_has_passed_warns_that_it_is_still_hidden(): void
    {
        $this->signInAs('Admin');
        $job = $this->job(['is_open' => false, 'deadline' => '2020-01-01']);

        $this->postJson("/admin/job-listings/{$job->id}/toggle", ['field' => 'is_open', 'value' => 1])
            ->assertOk()->assertJson(['ok' => true, 'state' => true, 'reload' => true]);

        $this->assertTrue($job->fresh()->is_open);
        $page = $this->get('/admin/job-listings');
        $page->assertSee('Switched on, but still not on the website')
            ->assertSee('Deadline was 01 Jan 2020. Move the deadline to a later date (or clear it) to show the job.');
        // a warning that stays until it is closed (persistent)
        $this->assertStringContainsString('"persistent":true', $page->getContent());
    }

    public function test_switching_off_never_warns(): void
    {
        $this->signInAs('Admin');
        $job = $this->job(['deadline' => '2020-01-01']);

        $this->postJson("/admin/job-listings/{$job->id}/toggle", ['field' => 'is_open', 'value' => 0])->assertOk()->assertJson(['state' => false]);

        $this->assertFalse($job->fresh()->is_open);
        $this->get('/admin/job-listings')->assertDontSee('Switched on, but still not on the website');
    }

    public function test_only_the_open_switch_can_be_flipped(): void
    {
        $this->signInAs('Admin');
        $job = $this->job();

        $this->postJson("/admin/job-listings/{$job->id}/toggle", ['field' => 'position', 'value' => 1])->assertForbidden();
    }

    // ---- the "On the website now" note ---------------------------------------------------------------------------

    public function test_the_website_note_follows_the_open_switch_and_the_deadline(): void
    {
        $this->signInAs('Admin');
        $live = fn (array $state, array $extra = []) => $this->postJson('/admin/job-listings/live/website_state', ['state' => $state] + $extra);

        $live(['is_open' => '1', 'deadline' => null])->assertOk()->assertExactJson(['html' => 'Visible: Shown on the Careers page.']);
        $live(['is_open' => '1', 'deadline' => ''])->assertExactJson(['html' => 'Visible: Shown on the Careers page.']);
        $live(['is_open' => '0', 'deadline' => null])->assertExactJson(['html' => 'Hidden: Switched off (Open is off).']);
        $live(['deadline' => '2099-01-01'])->assertExactJson(['html' => 'Hidden: Switched off (Open is off).']); // no switch sent = off
        $live(['is_open' => '1', 'deadline' => '2020-01-01'])
            ->assertExactJson(['html' => 'Deadline passed: Deadline was 01 Jan 2020. Move the deadline to a later date (or clear it) to show the job.']);
        $live(['is_open' => '1', 'deadline' => '2099-01-01'])->assertExactJson(['html' => 'Visible: Shown on the Careers page.']);
        $live(['is_open' => '1', 'deadline' => today()->toDateString()])->assertExactJson(['html' => 'Visible: Shown on the Careers page.']); // the deadline day itself is still open

        // while an existing job is edited the same note comes back (the record id is sent along)
        $job = $this->job();
        $live(['is_open' => '0'], ['_record' => $job->id])->assertExactJson(['html' => 'Hidden: Switched off (Open is off).']);
    }

    public function test_the_note_of_an_unfinished_date_stays_empty_instead_of_failing(): void
    {
        $this->signInAs('Admin');

        $this->postJson('/admin/job-listings/live/website_state', ['state' => ['is_open' => '1', 'deadline' => '20']])
            ->assertOk()->assertExactJson(['html' => '']);
    }

    public function test_the_note_is_filled_when_an_existing_job_is_opened(): void
    {
        $this->signInAs('Admin');
        $closed = $this->job(['is_open' => false]);
        $expired = $this->job(['slug' => 'expired', 'deadline' => '2020-01-01']);

        $this->get("/admin/job-listings/{$closed->id}/edit")->assertSee('Hidden: Switched off (Open is off).');
        $this->get("/admin/job-listings/{$expired->id}/edit")->assertSee('Deadline passed: Deadline was 01 Jan 2020.');
    }

    public function test_only_the_notes_of_this_form_can_be_asked_for(): void
    {
        $this->signInAs('Admin');

        $this->postJson('/admin/job-listings/live/position', ['state' => []])->assertNotFound();
        $this->postJson('/admin/job-listings/live/nothing', ['state' => []])->assertNotFound();
    }

    // ---- who may open it -----------------------------------------------------------------------------------------

    #[DataProvider('contentRoles')]
    public function test_the_content_roles_work_with_jobs(string $role): void
    {
        $this->signInAs($role);

        $this->get('/admin/job-listings')->assertOk();
        $this->get('/admin/job-listings/create')->assertOk();
        $this->get('/admin/job-departments')->assertOk();
    }

    #[DataProvider('otherRoles')]
    public function test_the_other_roles_are_sent_back_to_the_dashboard(string $role): void
    {
        $this->signInAs($role);
        $job = $this->job();

        $this->get('/admin/job-listings')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/job-listings/create')->assertRedirect(route('admin.dashboard'));
        $this->get("/admin/job-listings/{$job->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/job-listings', $this->form())->assertForbidden();
        $this->put("/admin/job-listings/{$job->id}", $this->form())->assertForbidden();
        $this->delete("/admin/job-listings/{$job->id}")->assertForbidden();
        $this->postJson("/admin/job-listings/{$job->id}/toggle", ['field' => 'is_open', 'value' => 0])->assertForbidden();
        $this->postJson('/admin/job-listings/live/website_state', ['state' => []])->assertForbidden();
        $this->assertNotNull(JobListing::find($job->id));
        // every refused page left the same notice for the next page
        $titles = collect(session('admin.toasts'))->pluck('title');
        $this->assertTrue($titles->contains('You do not have access to that page.'));
    }

    public function test_guests_go_to_the_login_page(): void
    {
        $this->get('/admin/job-listings')->assertRedirect(route('admin.login'));
    }

    public function test_the_careers_menu_is_for_the_content_roles(): void
    {
        $menu = fn (string $role) => collect(app(Registry::class)->navigation($this->makeUser($role)))
            ->firstWhere('group', 'Careers')['items'] ?? [];

        $this->assertSame(['Jobs', 'Job applications', 'Job departments'], array_column($menu('Content Editor'), 'label'));
        $this->assertSame(['Job applications'], array_column($menu('Sales Manager'), 'label')); // hiring is shared with sales managers
        $this->assertSame([], $menu('Sales Agent'));
    }

    public static function contentRoles(): array
    {
        return ['Super Admin' => ['Super Admin'], 'Admin' => ['Admin'], 'Content Editor' => ['Content Editor']];
    }

    public static function otherRoles(): array
    {
        return ['Sales Manager' => ['Sales Manager'], 'Sales Agent' => ['Sales Agent']];
    }
}
