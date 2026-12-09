<?php

namespace Tests\Feature\Admin;

use App\Models\MenuItem;
use App\Models\ProjectStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

class ProjectStatusesTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdmin(); // roles and the site menu (a status is a link under "Projects")
    }

    private function makeStatus(array $attributes = []): ProjectStatus
    {
        return ProjectStatus::create($attributes + ['name' => 'Ongoing', 'slug' => 'ongoing', 'sort_order' => 1]);
    }

    public function test_the_list_shows_the_statuses_and_can_be_searched(): void
    {
        $this->signInAs('Content Editor');
        $this->makeStatus();
        $this->makeStatus(['name' => 'Upcoming', 'slug' => 'upcoming', 'sort_order' => 2]);

        $this->get('/admin/project-statuses')->assertOk()->assertSee('Ongoing')->assertSee('Upcoming')->assertSee('New project status');
        $this->get('/admin/project-statuses?search=upcom')->assertOk()->assertSee('Upcoming')->assertDontSee('ongoing');
    }

    public function test_the_list_can_be_sorted(): void
    {
        $this->signInAs('Admin');
        $this->makeStatus(['wagtail_id' => 5]);
        $this->makeStatus(['name' => 'Upcoming', 'slug' => 'upcoming', 'sort_order' => 2, 'wagtail_id' => 9]);

        $this->get('/admin/project-statuses?sort=wagtail_id&dir=desc')->assertOk()->assertSeeInOrder(['Upcoming', 'Ongoing']);
        $this->get('/admin/project-statuses?sort=sort_order&dir=asc')->assertOk()->assertSeeInOrder(['Ongoing', 'Upcoming']);
    }

    public function test_create_saves_the_status_and_adds_it_to_the_menu(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/project-statuses', ['name' => 'Handed Over', 'slug' => 'handed-over', 'sort_order' => '4'])
            ->assertRedirect('/admin/project-statuses');

        $status = ProjectStatus::firstWhere('slug', 'handed-over');
        $this->assertSame(4, $status->sort_order);
        $projects = MenuItem::where('label', 'Projects')->first();
        $this->assertDatabaseHas('menu_items', ['parent_id' => $projects->id, 'label' => 'Handed Over', 'url' => '/projects?status=handed-over']);
        $this->get('/admin/project-statuses')->assertSee('Project status created.');
    }

    public function test_an_empty_order_becomes_zero(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/project-statuses', ['name' => 'Paused', 'slug' => 'paused', 'sort_order' => ''])->assertRedirect('/admin/project-statuses');

        $this->assertSame(0, ProjectStatus::firstWhere('slug', 'paused')->sort_order);
    }

    public function test_renaming_a_status_renames_its_menu_link_and_deleting_it_removes_the_link(): void
    {
        $this->signInAs('Admin');
        $status = $this->makeStatus(['name' => 'Handed Over', 'slug' => 'handed-over']);
        $this->assertDatabaseHas('menu_items', ['label' => 'Handed Over']);

        $this->put("/admin/project-statuses/{$status->id}", ['name' => 'Delivered', 'slug' => 'handed-over', 'sort_order' => 1])
            ->assertRedirect('/admin/project-statuses');
        $this->assertDatabaseHas('menu_items', ['label' => 'Delivered', 'url' => '/projects?status=handed-over']);
        $this->get('/admin/project-statuses')->assertSee('Project status saved.');

        $this->delete("/admin/project-statuses/{$status->id}")->assertRedirect('/admin/project-statuses');
        $this->assertNull(ProjectStatus::find($status->id));
        $this->assertDatabaseMissing('menu_items', ['label' => 'Delivered']);
        $this->get('/admin/project-statuses')->assertSee('Project status deleted.');
    }

    public function test_the_edit_page_is_filled_with_the_saved_values(): void
    {
        $this->signInAs('Admin');
        $status = $this->makeStatus(['name' => 'Ongoing', 'slug' => 'ongoing', 'sort_order' => 7]);

        $this->get("/admin/project-statuses/{$status->id}/edit")->assertOk()
            ->assertSee('value="Ongoing"', false)->assertSee('value="ongoing"', false)->assertSee('value="7"', false)
            ->assertSee('Used in web addresses such as /projects/ongoing.');
    }

    public function test_the_form_is_checked(): void
    {
        $this->signInAs('Admin');
        $this->makeStatus();

        $this->from('/admin/project-statuses/create')->post('/admin/project-statuses', ['name' => '', 'slug' => 'bad slug!'])
            ->assertRedirect('/admin/project-statuses/create')->assertSessionHasErrors(['name', 'slug']);
        $this->from('/admin/project-statuses/create')->post('/admin/project-statuses', ['name' => 'Again', 'slug' => 'ongoing'])
            ->assertSessionHasErrors(['slug']);
        $this->from('/admin/project-statuses/create')->post('/admin/project-statuses', ['name' => str_repeat('x', 61), 'slug' => str_repeat('s', 61), 'sort_order' => 'abc'])
            ->assertSessionHasErrors(['name', 'slug', 'sort_order']);
        $this->assertSame(1, ProjectStatus::count());
    }

    public function test_a_status_may_keep_its_own_slug_when_edited(): void
    {
        $this->signInAs('Admin');
        $status = $this->makeStatus();

        $this->put("/admin/project-statuses/{$status->id}", ['name' => 'Ongoing now', 'slug' => 'ongoing', 'sort_order' => 1])->assertSessionHasNoErrors();

        $this->assertSame('Ongoing now', $status->fresh()->name);
    }

    public function test_bulk_delete(): void
    {
        $this->signInAs('Admin');
        $a = $this->makeStatus(['slug' => 'a', 'name' => 'A']);
        $b = $this->makeStatus(['slug' => 'b', 'name' => 'B']);
        $c = $this->makeStatus(['slug' => 'c', 'name' => 'C']);

        $this->post('/admin/project-statuses/bulk-delete', ['ids' => [$a->id, $c->id]])->assertRedirect('/admin/project-statuses');

        $this->assertSame([$b->id], ProjectStatus::pluck('id')->all());
        $this->get('/admin/project-statuses')->assertSee('2 project statuses deleted.');
    }

    public function test_the_sales_team_cannot_open_it(): void
    {
        $this->signInAs('Sales Agent');

        $this->get('/admin/project-statuses')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/project-statuses/create')->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/project-statuses', ['name' => 'X', 'slug' => 'x'])->assertForbidden();
        $this->assertSame(0, ProjectStatus::count());
    }
}
