<?php

namespace Tests\Feature\Admin;

use App\Models\JobDepartment;
use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** Departments of the careers page (old Filament resource JobDepartmentResource): simple CRUD, rows can be dragged into order. */
class JobDepartmentsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function department(string $name, int $order = 0, ?string $slug = null): JobDepartment
    {
        return JobDepartment::create(['name' => $name, 'slug' => $slug ?? str($name)->slug()->toString(), 'sort_order' => $order]);
    }

    private function job(JobDepartment $department, string $slug): JobListing
    {
        return JobListing::create(['slug' => $slug, 'position' => ucfirst($slug), 'department_id' => $department->id, 'is_open' => true]);
    }

    // ---- list ---------------------------------------------------------------------------------------------------

    public function test_the_list_shows_the_departments_in_their_order_with_the_number_of_jobs(): void
    {
        $this->signInAs('Admin');
        $second = $this->department('Second Dept', 2);
        $first = $this->department('First Dept', 1);
        $this->job($first, 'one');
        $this->job($first, 'two');

        $page = $this->get('/admin/job-departments')
            ->assertOk()
            ->assertSee('Job departments')
            ->assertSeeInOrder(['First Dept', 'Second Dept'])
            ->assertSee('Reorder')
            ->assertSee('New job department');
        $this->assertMatchesRegularExpression('#badge badge-gray"\s*>2</span>#', $page->getContent());
        $this->assertMatchesRegularExpression('#badge badge-gray"\s*>0</span>#', $page->getContent());
    }

    public function test_the_list_is_searched_by_name(): void
    {
        $this->signInAs('Admin');
        $this->department('Finance');
        $this->department('Marketing');

        $this->get('/admin/job-departments?search=Fin')->assertSee('Finance')->assertDontSee('Marketing');
    }

    // ---- create / update / delete -------------------------------------------------------------------------------

    public function test_the_form_has_the_old_labels_and_help(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin/job-departments/create')
            ->assertOk()
            ->assertSee('New job department')
            ->assertSee('Lower numbers come first in the filter.')
            ->assertSee('Made from the name automatically; you can change it. Letters, numbers and dashes only.')
            ->assertSee('data-slug-target="slug"', false) // typing the name fills the slug
            ->assertSee('value="0"', false); // sort order starts at 0
    }

    public function test_a_department_is_created_updated_and_deleted(): void
    {
        $this->signInAs('Content Editor');

        $this->post('/admin/job-departments', ['name' => 'Legal Affairs', 'slug' => 'legal-affairs', 'sort_order' => 4])->assertRedirect('/admin/job-departments');
        $department = JobDepartment::firstWhere('slug', 'legal-affairs');
        $this->assertSame('Legal Affairs', $department->name);
        $this->assertSame(4, $department->sort_order);
        $this->get('/admin/job-departments')->assertSee('Job department created.');

        $this->get("/admin/job-departments/{$department->id}/edit")->assertOk()->assertSee('Edit job department')->assertSee('Legal Affairs');
        $this->put("/admin/job-departments/{$department->id}", ['name' => 'Legal', 'slug' => 'legal-affairs', 'sort_order' => 5])->assertRedirect('/admin/job-departments');
        $this->assertSame('Legal', $department->fresh()->name);
        $this->assertSame(5, $department->fresh()->sort_order);
        $this->get('/admin/job-departments')->assertSee('Job department saved.');

        $this->delete("/admin/job-departments/{$department->id}")->assertRedirect('/admin/job-departments');
        $this->assertNull(JobDepartment::find($department->id));
        $this->get('/admin/job-departments')->assertSee('Job department deleted.');
    }

    public function test_an_empty_sort_order_becomes_zero(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/job-departments', ['name' => 'Legal', 'slug' => 'legal', 'sort_order' => ''])->assertSessionHasNoErrors();

        $this->assertSame(0, JobDepartment::firstWhere('slug', 'legal')->sort_order);
    }

    public function test_the_fields_are_validated(): void
    {
        $this->signInAs('Admin');
        $this->department('Taken', 0, 'taken');

        $this->post('/admin/job-departments', [])->assertSessionHasErrors(['name', 'slug']);
        $this->post('/admin/job-departments', ['name' => 'X', 'slug' => 'taken'])->assertSessionHasErrors('slug');
        $this->post('/admin/job-departments', ['name' => 'X', 'slug' => 'has space'])->assertSessionHasErrors('slug');
        $this->post('/admin/job-departments', ['name' => str_repeat('x', 121), 'slug' => 'long'])->assertSessionHasErrors('name');
        $this->post('/admin/job-departments', ['name' => 'X', 'slug' => str_repeat('x', 121)])->assertSessionHasErrors('slug');
        $this->post('/admin/job-departments', ['name' => 'X', 'slug' => 'x', 'sort_order' => 'abc'])->assertSessionHasErrors('sort_order');
        $this->post('/admin/job-departments', ['name' => 'X', 'slug' => 'x', 'sort_order' => -1])->assertSessionHasErrors('sort_order');
        $this->assertSame(1, JobDepartment::count());

        // a department keeps its own slug on save
        $taken = JobDepartment::firstWhere('slug', 'taken');
        $this->put("/admin/job-departments/{$taken->id}", ['name' => 'Renamed', 'slug' => 'taken', 'sort_order' => 0])->assertSessionHasNoErrors();
    }

    public function test_deleting_a_department_keeps_its_jobs_without_a_department(): void
    {
        $this->signInAs('Admin');
        $department = $this->department('Finance');
        $job = $this->job($department, 'accountant');

        $this->delete("/admin/job-departments/{$department->id}")->assertRedirect('/admin/job-departments');

        $this->assertNull($job->fresh()->department_id);
    }

    public function test_departments_are_deleted_in_bulk(): void
    {
        $this->signInAs('Admin');
        $a = $this->department('A');
        $b = $this->department('B');
        $c = $this->department('C');

        $this->post('/admin/job-departments/bulk-delete', ['ids' => [$a->id, $b->id]])->assertRedirect('/admin/job-departments');

        $this->assertSame([$c->id], JobDepartment::pluck('id')->all());
        $this->get('/admin/job-departments')->assertSee('2 job departments deleted.');
    }

    // ---- drag order ---------------------------------------------------------------------------------------------

    public function test_the_reorder_page_lets_the_rows_be_dragged_and_the_new_order_is_saved(): void
    {
        $this->signInAs('Admin');
        $a = $this->department('Alpha', 1);
        $b = $this->department('Beta', 2);
        $c = $this->department('Gamma', 3);

        $this->get('/admin/job-departments?reorder=1')
            ->assertOk()
            ->assertSee('data-sortable-rows', false)
            ->assertSee('Done reordering')
            ->assertSee('Drag the rows by the handle into the order you want.');

        $this->postJson('/admin/job-departments/reorder', ['order' => [$c->id, $a->id, $b->id]])
            ->assertOk()->assertJson(['ok' => true, 'toast' => ['type' => 'success', 'title' => 'Order saved.']]);

        $this->assertSame(1, $c->fresh()->sort_order);
        $this->assertSame(2, $a->fresh()->sort_order);
        $this->assertSame(3, $b->fresh()->sort_order);
        $this->get('/admin/job-departments')->assertSeeInOrder(['Gamma', 'Alpha', 'Beta']);
    }

    public function test_the_order_of_the_departments_reaches_the_careers_filter_of_the_website(): void
    {
        $this->signInAs('Admin');
        $a = $this->department('Alpha', 1);
        $b = $this->department('Beta', 2);

        $this->postJson('/admin/job-departments/reorder', ['order' => [$b->id, $a->id]])->assertOk();

        $this->getJson('/api/v1/jobs')->assertOk()->assertJsonPath('departments.0.slug', 'beta')->assertJsonPath('departments.1.slug', 'alpha');
    }

    // ---- who may open it -----------------------------------------------------------------------------------------

    #[DataProvider('contentRoles')]
    public function test_the_content_roles_manage_departments(string $role): void
    {
        $this->signInAs($role);
        $department = $this->department('Finance');

        $this->get('/admin/job-departments')->assertOk();
        $this->get('/admin/job-departments/create')->assertOk();
        $this->get("/admin/job-departments/{$department->id}/edit")->assertOk();
        $this->postJson('/admin/job-departments/reorder', ['order' => [$department->id]])->assertOk();
    }

    #[DataProvider('otherRoles')]
    public function test_the_other_roles_are_sent_back_to_the_dashboard(string $role): void
    {
        $this->signInAs($role);
        $department = $this->department('Finance');

        $this->get('/admin/job-departments')->assertRedirect(route('admin.dashboard'));
        $this->get("/admin/job-departments/{$department->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/job-departments', ['name' => 'X', 'slug' => 'x'])->assertForbidden();
        $this->put("/admin/job-departments/{$department->id}", ['name' => 'X', 'slug' => 'x'])->assertForbidden();
        $this->delete("/admin/job-departments/{$department->id}")->assertForbidden();
        $this->postJson('/admin/job-departments/reorder', ['order' => [$department->id]])->assertForbidden();
        $this->assertSame('Finance', $department->fresh()->name);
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
