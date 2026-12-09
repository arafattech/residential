<?php

namespace Tests\Feature\Admin;

use App\Admin\Access;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** Customers: leads that were won and converted. They are listed and edited here, never created by hand. */
class CustomersTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Super Admin', 'Admin', 'Sales Manager', 'Sales Agent', 'Content Editor'] as $role) {
            Access::role($role); // a built-in role with the permissions it starts with
        }
    }

    private function user(string $role, string $name = 'U'): User
    {
        return $this->makeUser($role, ['name' => $name]);
    }

    private function customer(array $o = []): Customer
    {
        return Customer::create($o + ['name' => 'Customer', 'phone' => '01700000000', 'email' => 'customer@example.com']);
    }

    private function leadOf(User $owner, string $name = 'Lead'): Lead
    {
        return Lead::create(['type' => 'client', 'name' => $name, 'assigned_to' => $owner->id]);
    }

    /** A complete form post (a post replaces every field). */
    private function form(Customer $c, array $over = []): array
    {
        return $over + ['name' => $c->name, 'phone' => $c->phone, 'email' => $c->email, 'project_id' => $c->project_id, 'notes' => $c->notes];
    }

    // ---- who sees what ------------------------------------------------------------------------------------------

    public function test_managers_and_admins_see_every_customer_and_content_editors_none(): void
    {
        $agent = $this->user('Sales Agent', 'A');
        $this->customer(['name' => 'Owned Customer', 'lead_id' => $this->leadOf($agent)->id]);
        $this->customer(['name' => 'Orphan Customer']);

        foreach (['Super Admin', 'Admin', 'Sales Manager'] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/admin/customers')->assertOk()->assertSee('Owned Customer')->assertSee('Orphan Customer');
        }

        $this->actingAs($this->user('Content Editor'));
        $this->get('/admin/customers')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/customers/1/edit')->assertRedirect(route('admin.dashboard'));
        $this->put('/admin/customers/1', ['name' => 'x'])->assertForbidden();
    }

    public function test_an_agent_sees_only_the_customers_of_their_own_leads(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $mine = $this->customer(['name' => 'Mine Customer', 'lead_id' => $this->leadOf($a)->id]);
        $theirs = $this->customer(['name' => 'Theirs Customer', 'lead_id' => $this->leadOf($b)->id]);
        $orphan = $this->customer(['name' => 'Orphan Customer']); // no lead: not anybody's
        $this->actingAs($a);

        $this->get('/admin/customers')->assertOk()->assertSee('Mine Customer')->assertDontSee('Theirs Customer')->assertDontSee('Orphan Customer');
        $this->get("/admin/customers/{$mine->id}/edit")->assertOk();
        foreach ([$theirs, $orphan] as $other) {
            $this->get("/admin/customers/{$other->id}/edit")->assertNotFound();
            $this->put("/admin/customers/{$other->id}", $this->form($other, ['name' => 'Hacked']))->assertNotFound();
            $this->delete("/admin/customers/{$other->id}")->assertNotFound();
        }
        $this->assertSame(['Theirs Customer', 'Orphan Customer'], [$theirs->fresh()->name, $orphan->fresh()->name]);

        $this->get('/admin/customers?search=Theirs')->assertDontSee('Theirs Customer');
    }

    public function test_the_lead_an_agent_gave_away_takes_its_customer_out_of_their_list(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $lead = $this->leadOf($a);
        $this->customer(['name' => 'Moving Customer', 'lead_id' => $lead->id]);
        $this->actingAs($a);
        $this->get('/admin/customers')->assertSee('Moving Customer');

        $lead->update(['assigned_to' => $b->id]);

        $this->get('/admin/customers')->assertDontSee('Moving Customer');
    }

    // ---- there is no create page ----------------------------------------------------------------------------------

    public function test_customers_cannot_be_created_by_hand(): void
    {
        $this->actingAs($this->user('Super Admin'));

        $this->get('/admin/customers')->assertOk()->assertDontSee('New customer')->assertDontSee('Create the first one');
        $this->get('/admin/customers/create')->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/customers', ['name' => 'By hand'])->assertForbidden();
        $this->assertSame(0, Customer::count());
    }

    // ---- the list -----------------------------------------------------------------------------------------------

    public function test_the_list_has_the_old_columns_newest_first_and_a_search(): void
    {
        $agent = $this->user('Sales Agent', 'Agent One');
        $project = Project::create(['name' => 'Sky Tower', 'slug' => 'sky-tower']);
        $old = $this->customer(['name' => 'Older Customer']);
        $old->forceFill(['created_at' => '2026-01-05 09:30:00'])->save();
        $new = $this->customer(['name' => 'Newer Customer', 'project_id' => $project->id, 'converted_by' => $agent->id]);
        $new->forceFill(['created_at' => '2026-02-10 14:45:00'])->save();
        $this->actingAs($this->user('Super Admin'));

        $html = $this->get('/admin/customers')->assertOk()
            ->assertSeeInOrder(['Converted', 'Name', 'Phone', 'Email', 'Project', 'Converted by'])
            ->assertSeeInOrder(['Newer Customer', 'Older Customer'])
            ->assertSee('10 Feb 2026')->assertDontSee('10 Feb 2026 14:45')
            ->assertSee('Sky Tower')->assertSee('Agent One')
            ->assertSee('placeholder="Search"', false)
            ->getContent();

        // a person without a converting user shows a dash, and there are no filters on this list
        $this->assertMatchesRegularExpression('/<span class="muted">—<\/span>|cell-text[^>]*>\s*-\s*<\/span>/', $html);
        $this->assertStringNotContainsString('Filters', $html);

        $this->get('/admin/customers?sort=created_at&dir=asc')->assertSeeInOrder(['Older Customer', 'Newer Customer']);
        $this->get('/admin/customers?sort=name&dir=asc')->assertSeeInOrder(['Newer Customer', 'Older Customer']); // not sortable by name: the default order stays
    }

    public function test_search_looks_in_name_phone_and_email(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $this->customer(['name' => 'Karim Uddin', 'phone' => '01811111111', 'email' => 'karim@example.com']);
        $this->customer(['name' => 'Other Person', 'phone' => '01922222222', 'email' => 'other@example.com', 'notes' => 'karim sent him']);

        $this->get('/admin/customers?search=Karim')->assertSee('Karim Uddin')->assertDontSee('Other Person');
        $this->get('/admin/customers?search=01922')->assertSee('Other Person')->assertDontSee('Karim Uddin');
        $this->get('/admin/customers?search=other@example')->assertSee('Other Person')->assertDontSee('Karim Uddin');
    }

    public function test_the_list_has_no_bulk_delete_even_for_admins(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $this->customer();

        $this->get('/admin/customers')->assertOk()->assertDontSee('Delete selected')->assertDontSee('data-select-row', false);
    }

    // ---- the edit form --------------------------------------------------------------------------------------------

    public function test_the_edit_form_is_filled_with_the_customer(): void
    {
        $project = Project::create(['name' => 'Sky Tower', 'slug' => 'sky-tower']);
        $customer = $this->customer(['name' => 'Karim Uddin', 'email' => 'karim@example.com', 'project_id' => $project->id, 'notes' => 'Pays in instalments']);
        $this->actingAs($this->user('Sales Manager'));

        $html = $this->get("/admin/customers/{$customer->id}/edit")->assertOk()->assertSee('Edit customer')->getContent();

        foreach (['value="Karim Uddin"', 'value="01700000000"', 'value="karim@example.com"', 'Pays in instalments'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertMatchesRegularExpression('/<option value="'.$project->id.'" selected>Sky Tower/', $html);
        $this->assertStringContainsString('<option value="">None</option>', $html);
        $this->assertMatchesRegularExpression('/<textarea[^>]*name="notes"[^>]*rows="5"/', $html);
        foreach (['name', 'phone', 'email', 'project_id', 'notes'] as $field) {
            $this->assertMatchesRegularExpression('/name="'.$field.'"/', $html, $field);
        }
        $this->assertStringNotContainsString('Follow-up tasks', $html); // customers have no panels
    }

    public function test_saving_a_customer_goes_back_to_the_list_and_is_audited(): void
    {
        $admin = $this->user('Super Admin');
        $project = Project::create(['name' => 'Sky Tower', 'slug' => 'sky-tower']);
        $customer = $this->customer(['name' => 'Before']);
        $this->actingAs($admin);

        $this->put("/admin/customers/{$customer->id}", $this->form($customer, ['name' => 'After', 'project_id' => $project->id, 'notes' => 'Called twice', 'phone' => '+880 17-1111']))
            ->assertRedirect('/admin/customers');

        $fresh = $customer->fresh();
        $this->assertSame(['After', $project->id, 'Called twice', '+880 17-1111'], [$fresh->name, $fresh->project_id, $fresh->notes, $fresh->phone]);
        $this->get('/admin/customers')->assertSee('Customer saved.');
        $this->assertTrue(Activity::where('log_name', 'customer')->where('subject_id', $customer->id)->where('causer_id', $admin->id)->exists());
    }

    public function test_an_agent_edits_the_customer_of_their_own_lead(): void
    {
        $agent = $this->user('Sales Agent', 'A');
        $customer = $this->customer(['name' => 'Mine', 'lead_id' => $this->leadOf($agent)->id]);
        $this->actingAs($agent);

        $this->put("/admin/customers/{$customer->id}", $this->form($customer, ['notes' => 'Visited the site']))->assertRedirect('/admin/customers');

        $this->assertSame('Visited the site', $customer->fresh()->notes);
    }

    public function test_validation_follows_the_old_form(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $customer = $this->customer();
        $edit = "/admin/customers/{$customer->id}/edit";

        $this->from($edit)->put("/admin/customers/{$customer->id}", ['name' => '', 'phone' => 'call me', 'email' => 'nope', 'project_id' => 99999])
            ->assertRedirect($edit)->assertSessionHasErrors(['name', 'phone', 'email', 'project_id']);
        $this->from($edit)->put("/admin/customers/{$customer->id}", ['name' => str_repeat('n', 161), 'phone' => str_repeat('1', 51), 'email' => str_repeat('e', 160).'@a.com'])
            ->assertSessionHasErrors(['name', 'phone', 'email']);

        $this->assertSame('Customer', $customer->fresh()->name);
    }

    // ---- buttons ----------------------------------------------------------------------------------------------------

    public function test_the_original_lead_button(): void
    {
        $admin = $this->user('Super Admin');
        $lead = $this->leadOf($admin, 'Karim Uddin');
        $converted = $this->customer(['lead_id' => $lead->id]);
        $manual = $this->customer(['name' => 'No Lead']);
        $this->actingAs($admin);

        $this->get("/admin/customers/{$converted->id}/edit")->assertSee('Open original lead')
            ->assertSee('href="'.route('admin.leads.edit', ['record' => $lead->id]).'"', false);
        $this->get("/admin/customers/{$manual->id}/edit")->assertOk()->assertDontSee('Open original lead');

        // when the lead is deleted the customer stays, without the button
        $lead->delete();
        $this->assertNull($converted->fresh()->lead_id);
        $this->get("/admin/customers/{$converted->id}/edit")->assertOk()->assertDontSee('Open original lead');
    }

    public function test_only_admins_can_delete_customers(): void
    {
        $agent = $this->user('Sales Agent', 'A');
        $customer = $this->customer(['lead_id' => $this->leadOf($agent)->id]);
        $deleteForm = 'name="_method" value="DELETE"';

        $this->actingAs($agent);
        $this->get("/admin/customers/{$customer->id}/edit")->assertOk()->assertDontSee($deleteForm, false);
        $this->delete("/admin/customers/{$customer->id}")->assertForbidden();

        $this->actingAs($this->user('Sales Manager'));
        $this->get("/admin/customers/{$customer->id}/edit")->assertOk()->assertDontSee($deleteForm, false);
        $this->delete("/admin/customers/{$customer->id}")->assertForbidden();
        $this->assertNotNull(Customer::find($customer->id));

        $this->actingAs($this->user('Admin'));
        $this->get("/admin/customers/{$customer->id}/edit")->assertSee($deleteForm, false)->assertSee('Delete customer?', false);
        $this->delete("/admin/customers/{$customer->id}")->assertRedirect('/admin/customers');
        $this->assertNull(Customer::find($customer->id));
        $this->get('/admin/customers')->assertSee('Customer deleted.');
    }
}
