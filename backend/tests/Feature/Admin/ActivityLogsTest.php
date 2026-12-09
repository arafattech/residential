<?php

namespace Tests\Feature\Admin;

use App\Admin\Registry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** The read-only audit trail (old Filament resource ActivityLogResource, menu name "Audit log"). Admins only. */
class ActivityLogsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function entry(array $attributes = []): Activity
    {
        return Activity::create($attributes + [
            'log_name' => 'lead', 'event' => 'updated', 'description' => 'updated', 'subject_type' => 'App\\Models\\Lead', 'subject_id' => 10,
            'properties' => ['old' => ['status' => 'new'], 'attributes' => ['status' => 'won']],
        ]);
    }

    // ---- list ---------------------------------------------------------------------------------------------------

    public function test_the_list_shows_when_who_area_event_record_and_changes(): void
    {
        $user = $this->signInAs('Admin', ['name' => 'Sara Admin']);
        $this->entry([
            'causer_type' => User::class, 'causer_id' => $user->id, 'created_at' => '2026-03-04 15:30:45',
            'properties' => ['old' => ['project_id' => null, 'status' => 'new'], 'attributes' => ['project_id' => 13, 'status' => 'won']],
        ]);

        $this->get('/admin/activity-logs')
            ->assertOk()
            ->assertSee('Audit log')
            ->assertSeeInOrder(['When', 'Who', 'Area', 'Event', 'Record', 'Changes'])
            ->assertSee('04 Mar 2026 15:30:45')
            ->assertSee('Sara Admin')
            ->assertSee('>lead<', false)->assertSee('>updated<', false)
            ->assertSee('Lead #10')
            ->assertSee('project_id:  → 13; status: new → won'); // what was there before, then what it is now
    }

    public function test_an_entry_without_a_person_says_system_or_website(): void
    {
        $this->signInAs('Admin');
        $this->entry(); // made by a visitor of the website: no causer

        $this->get('/admin/activity-logs')->assertSee('System / website');
    }

    public function test_created_and_deleted_entries_show_what_was_stored_and_what_was_lost(): void
    {
        $this->signInAs('Admin');
        $this->entry(['event' => 'created', 'subject_id' => 1, 'properties' => ['attributes' => ['name' => 'Demo Client', 'tags' => ['a', 'b']]]]);
        $this->entry(['event' => 'deleted', 'subject_id' => 2, 'properties' => ['old' => ['name' => 'Gone Client']]]);

        $this->get('/admin/activity-logs')
            ->assertOk()
            ->assertSee('name: Demo Client; tags: ["a","b"]') // lists are shown as json
            ->assertDontSee('Gone Client'); // a deleted record has only "old" values, the old list shows no changes for it
    }

    public function test_a_long_change_is_cut_after_160_characters(): void
    {
        $this->signInAs('Admin');
        $this->entry(['properties' => ['attributes' => ['notes' => str_repeat('x', 300)]]]);

        $this->get('/admin/activity-logs')
            ->assertSee('notes: '.str_repeat('x', 153).'...')
            ->assertDontSee(str_repeat('x', 154));
    }

    public function test_the_newest_entry_comes_first_and_the_when_column_can_be_sorted(): void
    {
        $this->signInAs('Admin');
        $this->entry(['description' => 'first', 'subject_id' => 101, 'created_at' => '2026-01-01 10:00:00']);
        $this->entry(['description' => 'second', 'subject_id' => 102, 'created_at' => '2026-01-02 10:00:00']);

        $this->get('/admin/activity-logs')->assertSeeInOrder(['Lead #102', 'Lead #101']);
        $this->get('/admin/activity-logs?sort=created_at&dir=asc')->assertSeeInOrder(['Lead #101', 'Lead #102']);
        $this->get('/admin/activity-logs?sort=created_at&dir=desc')->assertSeeInOrder(['Lead #102', 'Lead #101']);
    }

    public function test_the_list_is_filtered_by_area_and_by_event(): void
    {
        $this->signInAs('Admin');
        $this->entry(['log_name' => 'lead', 'event' => 'created', 'subject_id' => 1]);
        $this->entry(['log_name' => 'customer', 'event' => 'updated', 'subject_type' => 'App\\Models\\Customer', 'subject_id' => 2]);
        $this->entry(['log_name' => 'customer', 'event' => 'deleted', 'subject_type' => 'App\\Models\\Customer', 'subject_id' => 3]);

        // the area filter lists the areas that exist, the event filter has the three events
        $page = $this->get('/admin/activity-logs')->assertOk();
        $page->assertSee('value="lead"', false)->assertSee('value="customer"', false)
            ->assertSee('value="created"', false)->assertSee('value="updated"', false)->assertSee('value="deleted"', false)
            ->assertSee('Created')->assertSee('Updated')->assertSee('Deleted');

        $this->get('/admin/activity-logs?filters[log_name]=customer')
            ->assertSee('Customer #2')->assertSee('Customer #3')->assertDontSee('Lead #1');
        $this->get('/admin/activity-logs?filters[event]=created')
            ->assertSee('Lead #1')->assertDontSee('Customer #2');
        $this->get('/admin/activity-logs?filters[log_name]=customer&filters[event]=deleted')
            ->assertSee('Customer #3')->assertDontSee('Customer #2')->assertDontSee('Lead #1');
    }

    public function test_an_empty_log_says_so(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin/activity-logs')->assertOk()->assertSee('No log entries found');
    }

    // ---- read only ----------------------------------------------------------------------------------------------

    public function test_nothing_can_be_added_changed_or_deleted_here(): void
    {
        $this->signInAs('Super Admin');
        $entry = $this->entry();

        $page = $this->get('/admin/activity-logs')->assertOk();
        $page->assertDontSee('New log entry');
        $page->assertDontSee('data-select-all', false); // no checkboxes, no "Delete selected"
        $page->assertDontSee('data-href=', false); // a row does not open anything
        $page->assertDontSee('title="Edit"', false);

        $this->get('/admin/activity-logs/create')->assertRedirect(route('admin.dashboard'));
        $this->get("/admin/activity-logs/{$entry->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/activity-logs', ['description' => 'x'])->assertForbidden();
        $this->put("/admin/activity-logs/{$entry->id}", ['description' => 'changed'])->assertForbidden();
        $this->delete("/admin/activity-logs/{$entry->id}")->assertForbidden();
        $this->post('/admin/activity-logs/bulk-delete', ['ids' => [$entry->id]])->assertForbidden();

        $this->assertSame(1, Activity::count());
        $this->assertSame('updated', $entry->fresh()->description);
    }

    // ---- who may open it -----------------------------------------------------------------------------------------

    #[DataProvider('adminRoles')]
    public function test_admins_and_super_admins_open_the_audit_log(string $role): void
    {
        $this->signInAs($role);

        $this->get('/admin/activity-logs')->assertOk();
    }

    #[DataProvider('otherRoles')]
    public function test_the_other_roles_are_sent_back_to_the_dashboard(string $role): void
    {
        $this->signInAs($role);
        $this->entry();

        $this->get('/admin/activity-logs')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/activity-logs?filters[event]=updated')->assertRedirect(route('admin.dashboard'));
    }

    public function test_guests_go_to_the_login_page(): void
    {
        $this->get('/admin/activity-logs')->assertRedirect(route('admin.login'));
    }

    public function test_the_menu_calls_it_audit_log_and_shows_it_to_admins_only(): void
    {
        $entry = fn (string $role) => collect(app(Registry::class)->navigation($this->makeUser($role)))
            ->firstWhere('group', 'System')['items'] ?? [];

        $this->assertContains('Audit log', array_column($entry('Admin'), 'label'));
        $this->assertContains('Users', array_column($entry('Admin'), 'label'));
        $this->assertNotContains('Audit log', array_column($entry('Content Editor'), 'label'));
        $this->assertNotContains('Audit log', array_column($entry('Sales Manager'), 'label'));
    }

    public static function adminRoles(): array
    {
        return ['Super Admin' => ['Super Admin'], 'Admin' => ['Admin']];
    }

    public static function otherRoles(): array
    {
        return ['Content Editor' => ['Content Editor'], 'Sales Manager' => ['Sales Manager'], 'Sales Agent' => ['Sales Agent']];
    }
}
