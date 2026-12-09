<?php

namespace Tests\Feature\Admin;

use App\Models\JobApplication;
use App\Models\JobDepartment;
use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** CV applications from the careers page (old Filament resource JobApplicationResource) and the private CV download. */
class JobApplicationsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function application(array $attributes = []): JobApplication
    {
        $job = JobListing::firstOrCreate(['slug' => 'site-engineer'], [
            'position' => 'Site Engineer', 'department_id' => JobDepartment::firstOrCreate(['slug' => 'engineering'], ['name' => 'Engineering'])->id,
            'is_open' => true,
        ]);

        return JobApplication::create($attributes + [
            'job_listing_id' => $job->id, 'job_title' => 'Site Engineer', 'name' => 'Rahim Uddin', 'email' => 'rahim@example.com',
            'phone' => '01700000000', 'message' => 'I would love to work with you.', 'cv_path' => 'cvs/2026/12/abc-my-cv.pdf', 'cv_name' => 'My CV.pdf', 'status' => 'new',
        ]);
    }

    // ---- list ---------------------------------------------------------------------------------------------------

    public function test_the_list_shows_who_applied_for_what_with_a_cv_button(): void
    {
        $this->signInAs('Admin');
        $app = $this->application(['status' => 'shortlisted']);

        $this->get('/admin/job-applications')
            ->assertOk()
            ->assertSee('Job applications')
            ->assertSee('Rahim Uddin')->assertSee('Site Engineer')->assertSee('rahim@example.com')->assertSee('01700000000')
            ->assertSee('Shortlisted') // the label of the status, not the stored word
            ->assertSee('href="'.route('admin.job-applications.cv', $app).'"', false)
            ->assertSee('target="_blank"', false);
    }

    public function test_applications_are_never_created_here_and_have_no_bulk_delete(): void
    {
        $this->signInAs('Admin');
        $this->application();

        $page = $this->get('/admin/job-applications')->assertOk();
        $page->assertDontSee('New job application');
        $page->assertDontSee('data-select-all', false); // no checkboxes: the old list could only open a row
        $page->assertDontSee('Delete selected');

        $this->get('/admin/job-applications/create')->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/job-applications', ['name' => 'x'])->assertForbidden();
        $this->assertSame(1, JobApplication::count());
    }

    public function test_the_list_is_searched_and_filtered_by_status(): void
    {
        $this->signInAs('Admin');
        $this->application();
        $this->application(['name' => 'Karim Hossain', 'email' => 'karim@example.com', 'job_title' => 'Accountant', 'status' => 'hired']);

        $this->get('/admin/job-applications?search=Karim')->assertSee('Karim Hossain')->assertDontSee('Rahim Uddin');
        $this->get('/admin/job-applications?search=Accountant')->assertSee('Karim Hossain')->assertDontSee('Rahim Uddin');
        $this->get('/admin/job-applications?search=rahim@example')->assertSee('Rahim Uddin')->assertDontSee('Karim Hossain');
        $this->get('/admin/job-applications?filters[status]=hired')->assertSee('Karim Hossain')->assertDontSee('Rahim Uddin');
        $this->get('/admin/job-applications?filters[status]=new')->assertSee('Rahim Uddin')->assertDontSee('Karim Hossain');
        $this->get('/admin/job-applications')->assertSee('Karim Hossain')->assertSee('Rahim Uddin');
    }

    public function test_the_newest_application_comes_first(): void
    {
        $this->signInAs('Admin');
        $this->application(['name' => 'Older Person', 'created_at' => now()->subDays(3)]);
        $this->application(['name' => 'Newer Person', 'created_at' => now()->subHour()]);

        $this->get('/admin/job-applications')->assertSeeInOrder(['Newer Person', 'Older Person']);
    }

    // ---- the page of one application ------------------------------------------------------------------------------

    public function test_an_application_page_shows_the_details_and_only_the_status_can_be_changed(): void
    {
        $this->signInAs('Admin');
        $app = $this->application(['created_at' => '2026-03-04 15:30:00']);

        $this->get("/admin/job-applications/{$app->id}/edit")
            ->assertOk()
            ->assertSee('Edit job application')
            ->assertSee('Application')
            ->assertSee('Site Engineer')->assertSee('Applied on')->assertSee('04 Mar 2026 15:30')
            ->assertSee('Rahim Uddin')->assertSee('rahim@example.com')->assertSee('01700000000')
            ->assertSee('I would love to work with you.')
            ->assertSee('My CV.pdf') // the CV link carries the name the person gave the file
            ->assertSee('href="'.route('admin.job-applications.cv', $app).'"', false)
            ->assertSee('value="interview"', false)->assertSee('Interview')->assertSee('<option value="new" selected>New</option>', false)
            ->assertDontSee('name="name"', false); // the details are read-only text, not inputs

        $this->put("/admin/job-applications/{$app->id}", ['status' => 'interview', 'name' => 'Changed', 'email' => 'changed@example.com'])
            ->assertRedirect('/admin/job-applications');

        $app->refresh();
        $this->assertSame('interview', $app->status);
        $this->assertSame('Rahim Uddin', $app->name); // never written by the form
        $this->assertSame('rahim@example.com', $app->email);
        $this->get('/admin/job-applications')->assertSee('Job application saved.')->assertSee('Interview');
    }

    public function test_empty_fields_of_an_application_show_a_dash(): void
    {
        $this->signInAs('Admin');
        $app = $this->application(['phone' => null, 'message' => null, 'job_title' => null, 'cv_name' => null]);

        $page = $this->get("/admin/job-applications/{$app->id}/edit")->assertOk();
        $page->assertSee('Download CV'); // the link text when the file has no name
        $this->assertGreaterThanOrEqual(3, substr_count($page->getContent(), '>-</div>'));
    }

    public function test_the_status_must_be_one_of_the_five(): void
    {
        $this->signInAs('Admin');
        $app = $this->application();

        $this->from("/admin/job-applications/{$app->id}/edit")->put("/admin/job-applications/{$app->id}", ['status' => 'maybe'])
            ->assertRedirect("/admin/job-applications/{$app->id}/edit")->assertSessionHasErrors('status');
        $this->put("/admin/job-applications/{$app->id}", [])->assertSessionHasErrors('status');
        $this->assertSame('new', $app->fresh()->status);

        foreach (['new', 'shortlisted', 'interview', 'rejected', 'hired'] as $status) {
            $this->put("/admin/job-applications/{$app->id}", ['status' => $status])->assertSessionHasNoErrors();
            $this->assertSame($status, $app->fresh()->status);
        }
    }

    public function test_an_application_is_deleted_from_its_own_page(): void
    {
        $this->signInAs('Admin');
        $app = $this->application();

        $this->get("/admin/job-applications/{$app->id}/edit")->assertSee('data-confirm-title="Delete job application?"', false);
        $this->delete("/admin/job-applications/{$app->id}")->assertRedirect('/admin/job-applications');

        $this->assertNull(JobApplication::find($app->id));
        $this->get('/admin/job-applications')->assertSee('Job application deleted.');
    }

    public function test_the_application_keeps_its_job_title_when_the_job_is_deleted(): void
    {
        $this->signInAs('Admin');
        $app = $this->application();

        JobListing::query()->delete();

        $this->assertNull($app->fresh()->job_listing_id);
        $this->get("/admin/job-applications/{$app->id}/edit")->assertOk()->assertSee('Site Engineer');
    }

    // ---- the CV download ------------------------------------------------------------------------------------------

    public function test_the_cv_route_has_the_old_address_and_name(): void
    {
        $this->assertSame('admin.job-applications.cv', app('router')->getRoutes()->match(app('request')->create('/admin/job-applications/7/cv'))->getName());
        $this->assertSame(url('/admin/job-applications/7/cv'), route('admin.job-applications.cv', 7));
    }

    public function test_a_guest_cannot_download_a_cv(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('cvs/2026/12/abc-my-cv.pdf', 'pdf-bytes');
        $app = $this->application();

        $this->get("/admin/job-applications/{$app->id}/cv")->assertRedirect(route('admin.login'));
    }

    #[DataProvider('hiringRoles')]
    public function test_the_hiring_roles_download_the_cv_with_the_name_the_applicant_gave_it(string $role): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('cvs/2026/12/abc-my-cv.pdf', 'pdf-bytes');
        $app = $this->application();
        $this->signInAs($role);

        $response = $this->get(route('admin.job-applications.cv', $app));

        $response->assertOk()->assertDownload('My CV.pdf');
        $this->assertSame('pdf-bytes', $response->streamedContent());
    }

    public function test_the_download_name_falls_back_to_the_stored_file_name(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('cvs/2026/12/abc-my-cv.pdf', 'pdf-bytes');
        $app = $this->application(['cv_name' => null]);
        $this->signInAs('Admin');

        $this->get(route('admin.job-applications.cv', $app))->assertDownload('abc-my-cv.pdf');
    }

    public function test_other_roles_cannot_download_a_cv(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('cvs/2026/12/abc-my-cv.pdf', 'pdf-bytes');
        $app = $this->application();
        $this->signInAs('Sales Agent');

        $this->get(route('admin.job-applications.cv', $app))->assertRedirect(route('admin.dashboard'));
    }

    public function test_a_missing_file_or_application_is_a_404(): void
    {
        Storage::fake('local');
        $app = $this->application(); // the file was never stored
        $this->signInAs('Admin');

        $this->get(route('admin.job-applications.cv', $app))->assertNotFound();
        $this->get('/admin/job-applications/999/cv')->assertNotFound();
    }

    // ---- who may open it -----------------------------------------------------------------------------------------

    #[DataProvider('hiringRoles')]
    public function test_the_hiring_roles_open_the_applications(string $role): void
    {
        $this->signInAs($role);
        $app = $this->application();

        $this->get('/admin/job-applications')->assertOk();
        $this->get("/admin/job-applications/{$app->id}/edit")->assertOk();
        $this->put("/admin/job-applications/{$app->id}", ['status' => 'rejected'])->assertRedirect('/admin/job-applications');
        $this->assertSame('rejected', $app->fresh()->status);
    }

    public function test_a_sales_agent_is_sent_back_to_the_dashboard(): void
    {
        $this->signInAs('Sales Agent');
        $app = $this->application();

        $this->get('/admin/job-applications')->assertRedirect(route('admin.dashboard'));
        $this->get("/admin/job-applications/{$app->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->put("/admin/job-applications/{$app->id}", ['status' => 'hired'])->assertForbidden();
        $this->delete("/admin/job-applications/{$app->id}")->assertForbidden();
        $this->assertSame('new', $app->fresh()->status);
    }

    public static function hiringRoles(): array
    {
        return [
            'Super Admin' => ['Super Admin'], 'Admin' => ['Admin'], 'Content Editor' => ['Content Editor'], 'Sales Manager' => ['Sales Manager'],
        ];
    }
}
