<?php

namespace Tests\Feature\Admin;

use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** The shared behaviour every resource gets from the admin framework, checked once on a simple resource (locations). */
class FrameworkTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    public function test_guests_go_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/locations')->assertRedirect(route('admin.login'));
    }

    public function test_create_save_and_delete_show_the_standard_toasts(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/locations', ['name' => 'Gulshan', 'slug' => 'gulshan', 'sort_order' => 3])
            ->assertRedirect('/admin/locations');
        $location = Location::firstWhere('slug', 'gulshan');
        $this->assertSame(3, $location->sort_order);
        $this->get('/admin/locations')->assertSee('Location created.');

        $this->put("/admin/locations/{$location->id}", ['name' => 'Gulshan 2', 'slug' => 'gulshan', 'sort_order' => 4])
            ->assertRedirect('/admin/locations');
        $this->get('/admin/locations')->assertSee('Location saved.');

        $this->delete("/admin/locations/{$location->id}")->assertRedirect('/admin/locations');
        $this->assertNull(Location::find($location->id));
        $this->get('/admin/locations')->assertSee('Location deleted.');
    }

    public function test_the_whole_form_can_come_as_one_json_field(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/locations', ['_form' => json_encode(['name' => '  Banani ', 'slug' => 'banani', 'sort_order' => '2'])])
            ->assertRedirect('/admin/locations');

        $this->assertSame('Banani', Location::firstWhere('slug', 'banani')->name);
    }

    public function test_validation_errors_come_back_on_the_form(): void
    {
        $this->signInAs('Admin');
        Location::create(['name' => 'Taken', 'slug' => 'taken', 'sort_order' => 1]);

        $this->from('/admin/locations/create')->post('/admin/locations', ['name' => '', 'slug' => 'taken'])
            ->assertRedirect('/admin/locations/create')
            ->assertSessionHasErrors(['name', 'slug']);
    }

    public function test_bulk_delete_removes_the_selected_rows(): void
    {
        $this->signInAs('Admin');
        $a = Location::create(['name' => 'A', 'slug' => 'a', 'sort_order' => 1]);
        $b = Location::create(['name' => 'B', 'slug' => 'b', 'sort_order' => 2]);
        $c = Location::create(['name' => 'C', 'slug' => 'c', 'sort_order' => 3]);

        $this->post('/admin/locations/bulk-delete', ['ids' => [$a->id, $b->id]])->assertRedirect('/admin/locations');

        $this->assertSame([$c->id], Location::pluck('id')->all());
        $this->get('/admin/locations')->assertSee('2 locations deleted.');
    }

    public function test_content_resources_are_closed_to_the_sales_team(): void
    {
        $this->signInAs('Sales Agent');

        $this->get('/admin/locations')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertSee('You do not have access to that page.');
    }
}
