<?php

namespace Tests\Feature\Admin;

use App\Admin\Access;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadTask;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/**
 * The CRM leads screens: who sees what, the list, the form and its hooks, the CSV, the bulk actions, "Convert to customer"
 * and the timeline / follow-up panels. (Ported from the old Filament Phase9 tests, plus the new HTTP flows.)
 */
class LeadsTest extends TestCase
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

    private function lead(array $o = []): Lead
    {
        return Lead::create($o + ['type' => 'client', 'name' => 'Lead', 'phone' => '01700000000']);
    }

    /** A complete form post for a lead (a post replaces every field, so it must carry them all). */
    private function form(Lead $lead, array $over = []): array
    {
        $lead = $lead->fresh(); // the database defaults (status, source) are only on a fresh copy

        return $over + [
            'name' => $lead->name, 'phone' => $lead->phone, 'email' => $lead->email, 'type' => $lead->type, 'message' => $lead->message,
            'status' => $lead->status, 'assigned_to' => $lead->assigned_to, 'project_id' => $lead->project_id, 'budget' => $lead->budget,
            'preferred_unit_size' => $lead->preferred_unit_size, 'source' => $lead->source, 'land_address' => $lead->land_address, 'land_size' => $lead->land_size,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function sentMails(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()->map(fn ($m) => [
            'to' => $m->getOriginalMessage()->getTo()[0]->getAddress(), 'subject' => $m->getOriginalMessage()->getSubject(),
        ])->all();
    }

    // ---- who sees what ------------------------------------------------------------------------------------------

    public function test_agent_sees_only_own_leads_and_cannot_open_others(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $mine = $this->lead(['name' => 'Mine Lead', 'assigned_to' => $a->id]);
        $theirs = $this->lead(['name' => 'Theirs Lead', 'assigned_to' => $b->id]);
        $this->actingAs($a);

        $this->get('/admin/leads')->assertOk()->assertSee('Mine Lead')->assertDontSee('Theirs Lead');
        $this->get("/admin/leads/{$mine->id}/edit")->assertOk();

        // somebody else's lead does not exist for this agent: every way in is a 404
        $this->get("/admin/leads/{$theirs->id}/edit")->assertNotFound();
        $this->put("/admin/leads/{$theirs->id}", $this->form($theirs, ['name' => 'Hacked']))->assertNotFound();
        $this->delete("/admin/leads/{$theirs->id}")->assertNotFound();
        $this->post("/admin/leads/{$theirs->id}/convert")->assertNotFound();
        $this->post("/admin/leads/{$theirs->id}/activities", ['activity' => ['type' => 'note', 'body' => 'x']])->assertNotFound();
        $this->post("/admin/leads/{$theirs->id}/tasks", ['task' => ['title' => 'x', 'due_at' => '2030-01-01T10:00']])->assertNotFound();
        $this->assertSame('Theirs Lead', $theirs->fresh()->name);
        $this->assertSame(0, LeadActivity::where('lead_id', $theirs->id)->where('type', '!=', 'note')->count());
    }

    public function test_agent_cannot_touch_the_tasks_of_somebody_elses_lead(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $theirs = $this->lead(['assigned_to' => $b->id]);
        $task = $theirs->tasks()->create(['user_id' => $b->id, 'title' => 'Call', 'due_at' => now()->addDay()]);
        $this->actingAs($a);

        $this->post("/admin/leads/{$theirs->id}/tasks/{$task->id}/done")->assertNotFound();
        $this->delete("/admin/leads/{$theirs->id}/tasks/{$task->id}")->assertNotFound();
        $this->assertNull($task->fresh()->done_at);
    }

    public function test_a_task_is_only_reachable_through_its_own_lead(): void
    {
        $admin = $this->user('Super Admin');
        $one = $this->lead(['name' => 'One']);
        $two = $this->lead(['name' => 'Two']);
        $task = $two->tasks()->create(['user_id' => $admin->id, 'title' => 'Call', 'due_at' => now()->addDay()]);
        $this->actingAs($admin);

        $this->post("/admin/leads/{$one->id}/tasks/{$task->id}/done")->assertNotFound();
        $this->delete("/admin/leads/{$one->id}/tasks/{$task->id}")->assertNotFound();
        $this->assertNotNull(LeadTask::find($task->id));
    }

    public function test_manager_sees_everything_and_content_editor_nothing(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $this->lead(['name' => 'Owned Lead', 'assigned_to' => $a->id]);
        $this->lead(['name' => 'Free Lead', 'type' => 'career']); // career leads are not handed out

        $this->actingAs($this->user('Sales Manager'));
        $this->get('/admin/leads')->assertOk()->assertSee('Owned Lead')->assertSee('Free Lead');

        $this->actingAs($this->user('Content Editor'));
        $this->get('/admin/leads')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/customers')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/leads/create')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertSee('You do not have access to that page.');
        $this->post('/admin/leads', ['name' => 'X', 'type' => 'client', 'status' => 'new'])->assertForbidden();
        $this->assertSame(0, Lead::where('name', 'X')->count());
    }

    public function test_every_crm_role_may_open_the_lead_screens_and_the_content_screens_stay_closed_to_agents(): void
    {
        foreach (['Super Admin', 'Admin', 'Sales Manager', 'Sales Agent'] as $role) {
            $this->actingAs($this->user($role));
            foreach (['leads', 'customers', 'leads/create'] as $page) {
                $this->get("/admin/{$page}")->assertOk();
            }
        }

        $this->actingAs($this->user('Sales Agent'));
        foreach (['locations', 'users'] as $page) {
            $this->get("/admin/{$page}")->assertRedirect(route('admin.dashboard'));
        }
    }

    public function test_the_menu_shows_the_new_lead_count_with_its_tooltip(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $this->lead(['assigned_to' => $a->id]);
        $this->lead(['assigned_to' => $a->id]);
        $this->lead(['assigned_to' => $a->id, 'status' => 'won']);
        $this->lead(['assigned_to' => $b->id]);

        $this->actingAs($a);
        $this->get('/admin')->assertSee('<span class="nav-badge" title="New leads">2</span>', false);

        $this->actingAs($this->user('Sales Manager'));
        $this->get('/admin')->assertSee('<span class="nav-badge" title="New leads">3</span>', false);

        // nothing new: no badge
        Lead::query()->update(['status' => 'contacted']);
        $this->get('/admin')->assertDontSee('nav-badge');
    }

    public function test_the_menu_lists_leads_and_customers_under_crm(): void
    {
        $this->actingAs($this->user('Sales Agent'));

        $this->get('/admin')->assertSee('CRM')->assertSee('href="'.route('admin.leads.index').'"', false)->assertSee('href="'.route('admin.customers.index').'"', false);
    }

    // ---- the list -----------------------------------------------------------------------------------------------

    public function test_the_list_shows_the_old_columns_and_the_newest_lead_first(): void
    {
        $admin = $this->user('Super Admin');
        $project = Project::create(['name' => 'Sky Tower', 'slug' => 'sky-tower']);
        $old = $this->lead(['name' => 'Older Lead']);
        $old->forceFill(['created_at' => '2026-01-05 09:30:00'])->saveQuietly();
        $new = $this->lead(['name' => 'Newer Lead', 'project_id' => $project->id, 'status' => 'won', 'type' => 'landowner']);
        $new->forceFill(['created_at' => '2026-02-10 14:45:00'])->saveQuietly();
        $this->actingAs($admin);

        $html = $this->get('/admin/leads')->assertOk()
            ->assertSeeInOrder(['Newer Lead', 'Older Lead'])
            ->assertSeeInOrder(['Received', 'Name', 'Type', 'Status', 'Phone', 'Email address', 'Project', 'Assigned to', 'Source'])
            ->assertSee('10 Feb 2026 14:45')
            ->assertSee('Sky Tower')
            ->assertSee('Landowner')
            ->assertSee('Nobody')
            ->getContent();

        // the badges: the type is primary, the status has its own colour
        $this->assertMatchesRegularExpression('/badge badge-primary[^>]*>\s*Landowner/', $html);
        $this->assertMatchesRegularExpression('/badge badge-success[^>]*>\s*Won/', $html);
        $this->assertMatchesRegularExpression('/badge badge-info[^>]*>\s*New/', $html);
        // the columns menu: the hidden ones can be switched on
        foreach (['Land address', 'Land size', 'Budget', 'Page url'] as $label) {
            $this->assertMatchesRegularExpression('/data-col-toggle="[a-z_.]+"[^>]*>\s*'.preg_quote($label, '/').'/', $html);
        }
        $this->assertMatchesRegularExpression('/<th data-col="land_address"\s+hidden/', $html);
        $this->assertDoesNotMatchRegularExpression('/<th data-col="source"\s+hidden/', $html);
    }

    public function test_search_looks_in_name_phone_and_email_only(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $this->lead(['name' => 'Karim Uddin', 'phone' => '01811111111', 'email' => 'karim@example.com', 'message' => 'wants a flat']);
        $this->lead(['name' => 'Other Person', 'phone' => '01922222222', 'email' => 'other@example.com', 'message' => 'karim recommended us']);

        $this->get('/admin/leads?search=Karim')->assertSee('Karim Uddin')->assertDontSee('Other Person');
        $this->get('/admin/leads?search=01922')->assertSee('Other Person')->assertDontSee('Karim Uddin');
        $this->get('/admin/leads?search=other@example')->assertSee('Other Person')->assertDontSee('Karim Uddin');
        $this->get('/admin/leads?search=flat')->assertDontSee('Karim Uddin')->assertDontSee('Other Person');
    }

    public function test_the_filters(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $agent = $this->user('Sales Agent', 'Agent One');
        $project = Project::create(['name' => 'Sky Tower', 'slug' => 'sky-tower']);
        $this->lead(['name' => 'Won Client', 'status' => 'won', 'type' => 'client', 'source' => 'website', 'assigned_to' => $agent->id]);
        $this->lead(['name' => 'Lost Land', 'status' => 'lost', 'type' => 'landowner', 'source' => 'facebook', 'assigned_to' => $agent->id]);
        $this->lead(['name' => 'Career Person', 'status' => 'new', 'type' => 'career', 'source' => 'website', 'project_id' => $project->id]);
        $dated = $this->lead(['name' => 'January Lead', 'assigned_to' => $agent->id]);
        $dated->forceFill(['created_at' => '2026-01-15 10:00:00'])->saveQuietly();

        $this->get('/admin/leads?filters[status][]=won&filters[status][]=lost')->assertSee('Won Client')->assertSee('Lost Land')->assertDontSee('Career Person');
        $this->get('/admin/leads?filters[type][]=career')->assertSee('Career Person')->assertDontSee('Won Client');
        $this->get('/admin/leads?filters[project_id]='.$project->id)->assertSee('Career Person')->assertDontSee('Won Client');
        $this->get('/admin/leads?filters[source]=facebook')->assertSee('Lost Land')->assertDontSee('Won Client');
        $this->get('/admin/leads?filters[assigned_to]='.$agent->id)->assertSee('Won Client')->assertDontSee('Career Person');
        $this->get('/admin/leads?filters[unassigned]=1')->assertSee('Career Person')->assertDontSee('Won Client');
        $this->get('/admin/leads?filters[received][from]=2026-01-10&filters[received][until]=2026-01-20')->assertSee('January Lead')->assertDontSee('Won Client');
        $this->get('/admin/leads?filters[received][from]=2026-01-16')->assertDontSee('January Lead')->assertSee('Won Client');
        $this->get('/admin/leads?filters[received][until]=2026-01-14')->assertDontSee('January Lead')->assertDontSee('Won Client');
    }

    public function test_the_filter_menu_offers_what_the_old_list_did_and_hides_the_manager_ones_from_agents(): void
    {
        $agent = $this->user('Sales Agent', 'Agent One');
        $this->lead(['name' => 'Mine', 'assigned_to' => $agent->id, 'source' => 'facebook']);

        $this->actingAs($this->user('Sales Manager'));
        $this->get('/admin/leads')->assertSee('Not assigned')->assertSee('filters[assigned_to]', false)->assertSee('filters[received][from]', false)
            ->assertSee('filters[project_id]', false)->assertSee('filters[source]', false)->assertSee('facebook');

        $this->actingAs($agent);
        $this->get('/admin/leads')->assertDontSee('Not assigned')->assertDontSee('filters[assigned_to]', false)
            ->assertSee('filters[status][]', false)->assertSee('filters[type][]', false);
    }

    public function test_an_agent_cannot_widen_the_list_with_a_filter(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $this->lead(['name' => 'Mine Lead', 'assigned_to' => $a->id]);
        $this->lead(['name' => 'Theirs Lead', 'assigned_to' => $b->id]);
        $this->actingAs($a);

        $this->get('/admin/leads?filters[assigned_to]='.$b->id)->assertDontSee('Theirs Lead');
        $this->get('/admin/leads?filters[unassigned]=1')->assertDontSee('Theirs Lead');
        $this->get('/admin/leads?search=Theirs')->assertDontSee('Theirs Lead');
    }

    public function test_row_actions_and_list_buttons_by_role(): void
    {
        $agent = $this->user('Sales Agent', 'Agent One');
        $this->lead(['name' => 'Mine', 'assigned_to' => $agent->id]);

        // admin: export, new lead, all three bulk actions
        $this->actingAs($this->user('Admin'));
        $this->get('/admin/leads')->assertSee('Export CSV')->assertSee('New lead')->assertSee('Assign to...')->assertSee('Change status...')->assertSee('Delete selected')
            ->assertSee('action="'.route('admin.leads.bulk-assign').'"', false)->assertSee('action="'.route('admin.leads.bulk-status').'"', false);

        // manager: export and assign, but no delete
        $this->actingAs($this->user('Sales Manager'));
        $this->get('/admin/leads')->assertSee('Export CSV')->assertSee('Assign to...')->assertSee('Change status...')->assertDontSee('Delete selected');

        // agent: no export, no assign, no delete; may change the status of their own leads and add a lead
        $this->actingAs($agent);
        $this->get('/admin/leads')->assertDontSee('Export CSV')->assertDontSee('Assign to...')->assertDontSee('Delete selected')
            ->assertSee('Change status...')->assertSee('New lead');
    }

    public function test_the_export_link_carries_the_search_and_filters_of_the_list(): void
    {
        $this->actingAs($this->user('Super Admin'));

        $html = $this->get('/admin/leads?search=karim&filters[status][]=won&sort=name&dir=asc')->getContent();

        $this->assertStringContainsString(route('admin.leads.export', ['search' => 'karim', 'filters' => ['status' => ['won']]]), html_entity_decode($html));
    }

    // ---- the form: create ---------------------------------------------------------------------------------------

    public function test_the_create_form_has_the_old_sections_fields_and_defaults(): void
    {
        $this->actingAs($this->user('Super Admin'));

        $html = $this->get('/admin/leads/create')->assertOk()->getContent();

        foreach (['Contact', 'Pipeline', 'Land', 'Where it came from', 'Email address', 'Assigned to', 'Land size (katha)', 'Campaign (UTM)', 'Nobody yet', 'None'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        foreach (['name', 'phone', 'email', 'type', 'message', 'status', 'assigned_to', 'project_id', 'budget', 'preferred_unit_size', 'source', 'land_address', 'land_size', 'page_url', 'ip', 'utm'] as $field) {
            $this->assertMatchesRegularExpression('/name="'.$field.'"/', $html, $field);
        }
        // defaults: type Contact, status New, source website; the Land section only shows for landowners
        $this->assertMatchesRegularExpression('/<option value="contact" selected>/', $html);
        $this->assertMatchesRegularExpression('/<option value="new" selected>/', $html);
        $this->assertStringContainsString('value="website"', $html);
        $this->assertStringContainsString('data-show-when=\'{"name":"type","values":["landowner"]}\'', $html);
        // the status box has no empty choice
        $this->assertDoesNotMatchRegularExpression('/<select[^>]*name="status"[^>]*>\s*<option value="">/', $html);
        // the "where it came from" boxes are only shown
        $this->assertMatchesRegularExpression('/<input[^>]*name="page_url"[^>]*readonly/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="ip"[^>]*readonly/', $html);
        $this->assertMatchesRegularExpression('/<textarea[^>]*name="utm"[^>]*readonly/', $html);
        $this->assertStringNotContainsString('Timeline', $html); // the panels belong to the edit page
    }

    public function test_the_agent_form_shows_themselves_as_the_owner_and_cannot_change_it(): void
    {
        $agent = $this->user('Sales Agent', 'Agent Smith');
        $this->actingAs($agent);

        $html = $this->get('/admin/leads/create')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<select[^>]*name="assigned_to"[^>]*disabled/', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$agent->id.'" selected>Agent Smith/', $html);
    }

    public function test_an_admin_creates_a_lead_with_every_field(): void
    {
        $admin = $this->user('Super Admin');
        $agent = $this->user('Sales Agent', 'Agent One');
        $project = Project::create(['name' => 'Sky Tower', 'slug' => 'sky-tower']);
        $this->actingAs($admin);

        $this->post('/admin/leads', [
            'name' => 'Karim Uddin', 'phone' => '+880 1711-111111', 'email' => 'karim@example.com', 'type' => 'client', 'message' => "Wants a 3 bed\nflat",
            'status' => 'contacted', 'assigned_to' => $agent->id, 'project_id' => $project->id, 'budget' => '1.5 crore', 'preferred_unit_size' => '1800 sqft', 'source' => 'facebook',
        ])->assertRedirect('/admin/leads');

        $lead = Lead::firstWhere('name', 'Karim Uddin');
        $this->assertSame('+880 1711-111111', $lead->phone);
        $this->assertSame('karim@example.com', $lead->email);
        $this->assertSame("Wants a 3 bed\nflat", $lead->message);
        $this->assertSame('contacted', $lead->status);
        $this->assertSame($agent->id, $lead->assigned_to);
        $this->assertSame($project->id, $lead->project_id);
        $this->assertSame('1.5 crore', $lead->budget);
        $this->assertSame('1800 sqft', $lead->preferred_unit_size);
        $this->assertSame('facebook', $lead->source);
        $this->get('/admin/leads')->assertSee('Lead created.');
    }

    public function test_the_defaults_are_used_when_a_lead_is_created_with_the_bare_minimum(): void
    {
        $this->actingAs($this->user('Super Admin'));

        $this->post('/admin/leads', ['name' => 'Bare', 'type' => 'contact', 'status' => 'new', 'source' => 'website'])->assertRedirect('/admin/leads');

        $lead = Lead::firstWhere('name', 'Bare');
        $this->assertSame('new', $lead->status);
        $this->assertSame('website', $lead->source);
        $this->assertNull($lead->assigned_to); // no agents exist, so nobody gets it
    }

    public function test_validation_follows_the_old_form(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $this->user('Sales Agent', 'Agent One');
        $outsider = $this->user('Content Editor', 'Editor');

        $this->from('/admin/leads/create')->post('/admin/leads', [
            'name' => '', 'phone' => 'call me', 'email' => 'not-an-email', 'type' => 'spam', 'status' => 'teleported',
            'assigned_to' => $outsider->id, 'project_id' => 99999, 'budget' => str_repeat('b', 121), 'preferred_unit_size' => str_repeat('u', 121), 'source' => str_repeat('s', 31),
        ])->assertRedirect('/admin/leads/create')
            ->assertSessionHasErrors(['name', 'phone', 'email', 'type', 'status', 'assigned_to', 'project_id', 'budget', 'preferred_unit_size', 'source']);

        $this->from('/admin/leads/create')->post('/admin/leads', [
            'name' => str_repeat('n', 161), 'phone' => str_repeat('1', 51), 'email' => str_repeat('e', 160).'@a.com', 'type' => 'client', 'status' => 'new',
        ])->assertSessionHasErrors(['name', 'phone', 'email']);
        $this->assertSame(0, Lead::count());
    }

    public function test_the_land_fields_are_only_kept_for_landowners(): void
    {
        $this->actingAs($this->user('Super Admin'));

        $this->post('/admin/leads', ['name' => 'Not Land', 'type' => 'client', 'status' => 'new', 'land_address' => 'Plot 5', 'land_size' => str_repeat('9', 100)])
            ->assertRedirect('/admin/leads')->assertSessionHasNoErrors();
        $this->assertNull(Lead::firstWhere('name', 'Not Land')->land_address);

        $this->post('/admin/leads', ['name' => 'Land Owner', 'type' => 'landowner', 'status' => 'new', 'land_address' => 'Plot 5, Road 3', 'land_size' => '5 katha'])
            ->assertRedirect('/admin/leads');
        $land = Lead::firstWhere('name', 'Land Owner');
        $this->assertSame('Plot 5, Road 3', $land->land_address);
        $this->assertSame('5 katha', $land->land_size);

        $this->from('/admin/leads/create')->post('/admin/leads', ['name' => 'Big Land', 'type' => 'landowner', 'status' => 'new', 'land_size' => str_repeat('9', 61)])
            ->assertSessionHasErrors(['land_size']);
    }

    public function test_changing_the_type_away_from_landowner_keeps_the_land_data(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $lead = $this->lead(['type' => 'landowner', 'land_address' => 'Plot 5', 'land_size' => '5 katha']);

        $this->put("/admin/leads/{$lead->id}", $this->form($lead, ['type' => 'client', 'land_address' => 'ignored', 'land_size' => 'ignored']))->assertRedirect('/admin/leads');

        $this->assertSame('client', $lead->fresh()->type);
        $this->assertSame('Plot 5', $lead->fresh()->land_address);
    }

    public function test_the_came_from_boxes_are_never_saved(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $lead = $this->lead(['page_url' => 'https://site.test/contact', 'ip' => '10.0.0.1', 'utm' => ['utm_source' => 'fb', 'utm_medium' => 'cpc']]);

        $html = $this->get("/admin/leads/{$lead->id}/edit")->assertOk()->getContent();
        $this->assertStringContainsString('https://site.test/contact', $html);
        $this->assertStringContainsString('10.0.0.1', $html);
        $this->assertStringContainsString("utm_source: fb\nutm_medium: cpc", $html);

        $this->put("/admin/leads/{$lead->id}", $this->form($lead, ['page_url' => 'x', 'ip' => 'y', 'utm' => 'z']))->assertRedirect('/admin/leads');
        $fresh = $lead->fresh();
        $this->assertSame('https://site.test/contact', $fresh->page_url);
        $this->assertSame('10.0.0.1', $fresh->ip);
        $this->assertSame(['utm_source' => 'fb', 'utm_medium' => 'cpc'], $fresh->utm);
    }

    // ---- who owns a new lead --------------------------------------------------------------------------------------

    public function test_round_robin_gives_each_agent_a_turn_and_skips_career_leads(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');
        $b = $this->user('Sales Agent', 'Agent B');

        $owners = collect(range(1, 4))->map(fn ($i) => $this->lead(['name' => "L{$i}"])->fresh()->assigned_to);

        $this->assertSame([$a->id, $b->id, $a->id, $b->id], $owners->all());
        $this->assertNull($this->lead(['type' => 'career', 'name' => 'Applicant'])->fresh()->assigned_to);
    }

    public function test_a_lead_made_in_the_admin_without_an_owner_goes_round_robin(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');
        $b = $this->user('Sales Agent', 'Agent B');
        $this->actingAs($this->user('Sales Manager'));

        foreach (['One', 'Two', 'Three'] as $name) {
            $this->post('/admin/leads', ['name' => $name, 'type' => 'client', 'status' => 'new', 'assigned_to' => ''])->assertRedirect('/admin/leads');
        }
        $this->post('/admin/leads', ['name' => 'Applicant', 'type' => 'career', 'status' => 'new'])->assertRedirect('/admin/leads');

        $this->assertSame([$a->id, $b->id, $a->id], Lead::whereIn('name', ['One', 'Two', 'Three'])->orderBy('id')->pluck('assigned_to')->all());
        $this->assertNull(Lead::firstWhere('name', 'Applicant')->assigned_to);
    }

    public function test_a_manager_can_hand_a_new_lead_to_somebody_and_it_is_not_given_away_again(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');
        $b = $this->user('Sales Agent', 'Agent B');
        $this->actingAs($this->user('Sales Manager'));

        $this->post('/admin/leads', ['name' => 'Picked', 'type' => 'client', 'status' => 'new', 'assigned_to' => $b->id]);

        $this->assertSame($b->id, Lead::firstWhere('name', 'Picked')->assigned_to);
    }

    public function test_an_agent_owns_the_leads_they_add_even_when_round_robin_is_on_somebody_elses_turn(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $this->actingAs($a);

        foreach (['First', 'Second'] as $name) {
            // the box is disabled in the browser, so a crafted post that names somebody else must not work either
            $this->post('/admin/leads', ['name' => $name, 'type' => 'client', 'status' => 'new', 'assigned_to' => $b->id])->assertRedirect('/admin/leads');
        }

        $this->assertSame(2, Lead::where('assigned_to', $a->id)->count());
        $this->assertSame(0, Lead::where('assigned_to', $b->id)->count());
    }

    public function test_no_agents_means_the_lead_stays_unassigned(): void
    {
        $this->assertNull($this->lead()->fresh()->assigned_to);
    }

    public function test_the_assignee_is_notified_in_app_and_by_email(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');

        $lead = $this->lead(['name' => 'Fresh']);

        $this->assertSame(1, $a->notifications()->count());
        $data = $a->notifications()->first()->data;
        $this->assertSame('New lead assigned to you', $data['title']);
        $this->assertSame('Client: Fresh', $data['body']);
        $this->assertSame(route('admin.leads.edit', ['record' => $lead->id]), $data['actions'][0]['url']);
        $this->assertStringEndsWith("/admin/leads/{$lead->id}/edit", $data['actions'][0]['url']);
        $this->assertSame([['to' => $a->email, 'subject' => '[CRM] New lead: Fresh']], $this->sentMails());
    }

    // ---- the form: edit -----------------------------------------------------------------------------------------

    public function test_the_edit_form_is_filled_with_the_lead(): void
    {
        $agent = $this->user('Sales Agent', 'Agent One');
        $project = Project::create(['name' => 'Sky Tower', 'slug' => 'sky-tower']);
        $lead = $this->lead([
            'name' => 'Karim Uddin', 'email' => 'karim@example.com', 'message' => 'Hello there', 'type' => 'landowner', 'status' => 'negotiation', 'assigned_to' => $agent->id,
            'project_id' => $project->id, 'budget' => '2 crore', 'preferred_unit_size' => '2000', 'source' => 'referral', 'land_address' => 'Plot 9', 'land_size' => '4 katha',
        ]);
        $this->actingAs($this->user('Sales Manager'));

        $html = $this->get("/admin/leads/{$lead->id}/edit")->assertOk()->getContent();

        foreach (['value="Karim Uddin"', 'value="karim@example.com"', 'Hello there', 'value="2 crore"', 'value="2000"', 'value="referral"', 'value="Plot 9"', 'value="4 katha"', 'value="01700000000"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertMatchesRegularExpression('/<option value="landowner" selected>/', $html);
        $this->assertMatchesRegularExpression('/<option value="negotiation" selected>/', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$agent->id.'" selected>Agent One/', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$project->id.'" selected>Sky Tower/', $html);
        $this->assertDoesNotMatchRegularExpression('/<select[^>]*name="assigned_to"[^>]*disabled/', $html); // a manager may change the owner
    }

    public function test_saving_goes_back_to_the_list_with_the_standard_toast(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $lead = $this->lead(['name' => 'Before']);

        $this->put("/admin/leads/{$lead->id}", $this->form($lead, ['name' => 'After']))->assertRedirect('/admin/leads');

        $this->assertSame('After', $lead->fresh()->name);
        $this->get('/admin/leads')->assertSee('Lead saved.');
    }

    public function test_a_status_change_is_written_to_the_timeline_and_the_audit_log(): void
    {
        $admin = $this->user('Super Admin');
        $lead = $this->lead();
        $this->actingAs($admin);

        $this->put("/admin/leads/{$lead->id}", $this->form($lead, ['status' => 'contacted']))->assertRedirect('/admin/leads');

        $this->assertSame('contacted', $lead->fresh()->status);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'status_change', 'body' => 'New → Contacted', 'user_id' => $admin->id]);
        $this->assertTrue(Activity::where('log_name', 'lead')->where('subject_id', $lead->id)->where('causer_id', $admin->id)->exists());
    }

    public function test_changing_the_owner_is_written_to_the_timeline_and_tells_the_new_owner(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');
        $b = $this->user('Sales Agent', 'Agent B');
        $lead = $this->lead(['assigned_to' => $a->id]);
        $manager = $this->user('Sales Manager');
        $this->actingAs($manager);

        $this->put("/admin/leads/{$lead->id}", $this->form($lead, ['assigned_to' => $b->id]))->assertRedirect('/admin/leads');

        $this->assertSame($b->id, $lead->fresh()->assigned_to);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'note', 'body' => 'Assigned to Agent B', 'user_id' => $manager->id]);
        $this->assertSame(1, $b->notifications()->count());
        $this->assertSame([['to' => $b->email, 'subject' => '[CRM] New lead: Lead']], $this->sentMails());

        // "Nobody yet" takes the owner away again
        $this->put("/admin/leads/{$lead->id}", $this->form($lead->fresh(), ['assigned_to' => '']))->assertRedirect('/admin/leads');
        $this->assertNull($lead->fresh()->assigned_to);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'body' => 'Assigned to nobody']);
    }

    public function test_an_agent_edits_their_lead_but_cannot_give_it_away(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $lead = $this->lead(['assigned_to' => $a->id]);
        $this->actingAs($a);

        $this->put("/admin/leads/{$lead->id}", $this->form($lead, ['name' => 'Renamed', 'status' => 'site_visit', 'assigned_to' => $b->id]))->assertRedirect('/admin/leads');

        $fresh = $lead->fresh();
        $this->assertSame('Renamed', $fresh->name);
        $this->assertSame('site_visit', $fresh->status);
        $this->assertSame($a->id, $fresh->assigned_to);
    }

    // ---- delete -------------------------------------------------------------------------------------------------

    public function test_only_admins_can_delete_leads(): void
    {
        $agent = $this->user('Sales Agent', 'A');
        $lead = $this->lead(['assigned_to' => $agent->id]);
        $deleteForm = 'name="_method" value="DELETE"'; // the update and delete forms share one address, the method tells them apart

        $this->actingAs($agent);
        $this->get("/admin/leads/{$lead->id}/edit")->assertOk()->assertDontSee($deleteForm, false)->assertDontSee('Delete lead?', false);
        $this->delete("/admin/leads/{$lead->id}")->assertForbidden();

        $this->actingAs($this->user('Sales Manager'));
        $this->get("/admin/leads/{$lead->id}/edit")->assertOk()->assertDontSee($deleteForm, false);
        $this->delete("/admin/leads/{$lead->id}")->assertForbidden();
        $this->post('/admin/leads/bulk-delete', ['ids' => [$lead->id]])->assertForbidden();
        $this->assertNotNull(Lead::find($lead->id));

        $this->actingAs($this->user('Admin'));
        $this->get("/admin/leads/{$lead->id}/edit")->assertSee($deleteForm, false)->assertSee('Delete lead?', false);
        $this->delete("/admin/leads/{$lead->id}")->assertRedirect('/admin/leads');
        $this->assertNull(Lead::find($lead->id));
        $this->get('/admin/leads')->assertSee('Lead deleted.');
    }

    public function test_an_admin_can_delete_leads_in_bulk(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $a = $this->lead(['name' => 'A']);
        $b = $this->lead(['name' => 'B']);
        $c = $this->lead(['name' => 'C']);

        $this->post('/admin/leads/bulk-delete', ['ids' => [$a->id, $b->id]])->assertRedirect('/admin/leads');

        $this->assertSame([$c->id], Lead::pluck('id')->all());
        $this->get('/admin/leads')->assertSee('2 leads deleted.');
    }

    // ---- bulk actions ---------------------------------------------------------------------------------------------

    public function test_bulk_assign_moves_the_selected_leads_and_tells_the_new_owner(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');
        $b = $this->user('Sales Agent', 'Agent B');
        $manager = $this->user('Sales Manager');
        $l1 = $this->lead(['name' => 'One', 'assigned_to' => $a->id]);
        $l2 = $this->lead(['name' => 'Two', 'assigned_to' => $a->id]);
        $left = $this->lead(['name' => 'Left alone', 'assigned_to' => $a->id]);
        $this->actingAs($manager);

        $this->from('/admin/leads?search=o')->post('/admin/leads/bulk-assign', ['ids' => [$l1->id, $l2->id], 'assigned_to' => $b->id])->assertRedirect('/admin/leads?search=o');

        $this->assertSame([$b->id, $b->id, $a->id], [$l1->fresh()->assigned_to, $l2->fresh()->assigned_to, $left->fresh()->assigned_to]);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $l1->id, 'body' => 'Assigned to Agent B', 'user_id' => $manager->id]);
        $this->assertSame(2, $b->notifications()->count());
        $this->get('/admin/leads')->assertSee('2 leads assigned');
    }

    public function test_bulk_assign_is_for_managers_and_admins_only_and_needs_a_real_owner(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');
        $b = $this->user('Sales Agent', 'Agent B');
        $lead = $this->lead(['name' => 'One', 'assigned_to' => $a->id]);

        $this->actingAs($a);
        $this->post('/admin/leads/bulk-assign', ['ids' => [$lead->id], 'assigned_to' => $b->id])->assertForbidden();
        $this->assertSame($a->id, $lead->fresh()->assigned_to);

        $this->actingAs($this->user('Admin'));
        $this->post('/admin/leads/bulk-assign', ['ids' => [$lead->id], 'assigned_to' => $this->user('Content Editor')->id])->assertSessionHasErrors('assigned_to');
        $this->post('/admin/leads/bulk-assign', ['ids' => [$lead->id]])->assertSessionHasErrors('assigned_to');
        $this->post('/admin/leads/bulk-assign', ['ids' => [], 'assigned_to' => $b->id])->assertRedirect();
        $this->assertSame($a->id, $lead->fresh()->assigned_to);

        $this->actingAs($this->user('Content Editor'));
        $this->post('/admin/leads/bulk-assign', ['ids' => [$lead->id], 'assigned_to' => $b->id])->assertForbidden();
    }

    public function test_bulk_status_changes_the_status_and_writes_the_timeline(): void
    {
        $admin = $this->user('Super Admin');
        $l1 = $this->lead(['name' => 'One']);
        $l2 = $this->lead(['name' => 'Two']);
        $this->actingAs($admin);

        $this->post('/admin/leads/bulk-status', ['ids' => [$l1->id, $l2->id], 'status' => 'lost'])->assertRedirect();

        $this->assertSame(['lost', 'lost'], [$l1->fresh()->status, $l2->fresh()->status]);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $l1->id, 'type' => 'status_change', 'body' => 'New → Lost', 'user_id' => $admin->id]);
        $this->get('/admin/leads')->assertSee('2 leads updated');

        $this->post('/admin/leads/bulk-status', ['ids' => [$l1->id], 'status' => 'nonsense'])->assertSessionHasErrors('status');
    }

    public function test_an_agent_can_bulk_change_the_status_of_their_own_leads_only(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $mine = $this->lead(['name' => 'Mine', 'assigned_to' => $a->id]);
        $theirs = $this->lead(['name' => 'Theirs', 'assigned_to' => $b->id]);
        $this->actingAs($a);

        $this->post('/admin/leads/bulk-status', ['ids' => [$mine->id, $theirs->id], 'status' => 'won'])->assertRedirect();

        $this->assertSame('won', $mine->fresh()->status);
        $this->assertSame('new', $theirs->fresh()->status);
        $this->get('/admin/leads')->assertSee('1 leads updated');
    }

    public function test_a_bulk_action_without_a_selection_only_warns(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $lead = $this->lead();

        $this->post('/admin/leads/bulk-status', ['status' => 'won'])->assertRedirect();

        $this->assertSame('new', $lead->fresh()->status);
        $this->get('/admin/leads')->assertSee('Select at least one row first.');
    }

    // ---- the CSV --------------------------------------------------------------------------------------------------

    public function test_the_csv_export(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 05:06:07'));
        $agent = $this->user('Sales Agent', 'Agent, One');
        $project = Project::create(['name' => 'Sky "Tower"', 'slug' => 'sky-tower']);
        $first = $this->lead([
            'name' => 'Karim Uddin', 'phone' => '01711111111', 'email' => 'karim@example.com', 'type' => 'landowner', 'status' => 'site_visit', 'project_id' => $project->id,
            'source' => 'facebook', 'budget' => '2 crore', 'land_address' => 'Plot 9', 'land_size' => '4 katha', 'message' => 'Hello, there',
        ]);
        $first->forceFill(['created_at' => '2026-02-10 14:45:00'])->saveQuietly();
        $this->lead(['name' => '=EVIL()', 'phone' => '+8801', 'message' => '@home', 'email' => '-x@example.com', 'budget' => "\tTab"]);
        $this->actingAs($this->user('Sales Manager'));

        $response = $this->get('/admin/leads/export')->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertSame('attachment; filename=leads-2026-03-04-050607.csv', $response->headers->get('Content-Disposition'));
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv); // Excel reads it as UTF-8
        $rows = array_map('str_getcsv', explode("\n", trim(substr($csv, 3))));
        $this->assertSame(['ID', 'Received', 'Type', 'Status', 'Name', 'Phone', 'Email', 'Project', 'Assigned to', 'Source', 'Budget', 'Land address', 'Land size', 'Message'], $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertSame(
            [(string) $first->id, '2026-02-10 14:45', 'Landowner', 'Site visit', 'Karim Uddin', '01711111111', 'karim@example.com', 'Sky "Tower"', 'Agent, One', 'facebook', '2 crore', 'Plot 9', '4 katha', 'Hello, there'],
            $rows[1],
        );
        // cells that start with = + - @ tab are quoted with an apostrophe so Excel does not run them
        $this->assertSame(["'=EVIL()", "'+8801", "'-x@example.com", "'\tTab", "'@home"], [$rows[2][4], $rows[2][5], $rows[2][6], $rows[2][10], $rows[2][13]]);
    }

    public function test_the_csv_holds_what_the_list_shows(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $this->lead(['name' => 'Karim Uddin', 'status' => 'won']);
        $this->lead(['name' => 'Rahim Uddin', 'status' => 'lost']);
        $this->lead(['name' => 'Other Person', 'status' => 'won']);

        $names = fn (string $query) => collect(array_map('str_getcsv', explode("\n", trim(substr($this->get('/admin/leads/export'.$query)->streamedContent(), 3)))))->skip(1)->pluck(4)->all();

        $this->assertSame(['Karim Uddin', 'Rahim Uddin', 'Other Person'], $names(''));
        $this->assertSame(['Karim Uddin', 'Rahim Uddin'], $names('?search=Uddin'));
        $this->assertSame(['Karim Uddin', 'Other Person'], $names('?filters[status][]=won'));
        $this->assertSame(['Karim Uddin'], $names('?search=Uddin&filters[status][]=won'));
    }

    public function test_the_csv_is_for_managers_and_admins_only(): void
    {
        $agent = $this->user('Sales Agent', 'A');
        $this->lead(['assigned_to' => $agent->id]);

        $this->actingAs($agent);
        $this->get('/admin/leads/export')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->user('Content Editor'));
        $this->get('/admin/leads/export')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->user('Admin'));
        $this->get('/admin/leads/export')->assertOk();
    }

    // ---- convert to customer --------------------------------------------------------------------------------------

    public function test_convert_to_customer(): void
    {
        $admin = $this->user('Super Admin');
        $project = Project::create(['name' => 'Sky Tower', 'slug' => 'sky-tower']);
        $lead = $this->lead(['name' => 'Karim Uddin', 'email' => 'karim@example.com', 'project_id' => $project->id, 'status' => 'negotiation']);
        $this->actingAs($admin);

        $this->get("/admin/leads/{$lead->id}/edit")->assertOk()
            ->assertSee('Convert to customer')
            ->assertSee('action="'.route('admin.leads.convert', ['record' => $lead->id]).'"', false)
            ->assertSee('Creates a customer from this lead and marks the lead as Won.')
            ->assertDontSee('Open customer');

        $this->post("/admin/leads/{$lead->id}/convert")->assertRedirect("/admin/leads/{$lead->id}/edit");

        $customer = Customer::firstWhere('lead_id', $lead->id);
        $this->assertSame(['Karim Uddin', 'karim@example.com', '01700000000', $project->id, $admin->id], [$customer->name, $customer->email, $customer->phone, $customer->project_id, $customer->converted_by]);
        $this->assertSame('won', $lead->fresh()->status);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'note', 'body' => 'Converted to customer', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'status_change', 'body' => 'Negotiation → Won']);

        // the page now offers the customer instead, and says what happened
        $this->get("/admin/leads/{$lead->id}/edit")->assertSee('Customer created')
            ->assertSee('Open customer')->assertSee('href="'.route('admin.customers.edit', ['record' => $customer->id]).'"', false)
            ->assertDontSee('Convert to customer');
    }

    public function test_a_lead_is_converted_only_once(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $lead = $this->lead();

        $this->post("/admin/leads/{$lead->id}/convert");
        $this->post("/admin/leads/{$lead->id}/convert")->assertRedirect("/admin/leads/{$lead->id}/edit");

        $this->assertSame(1, Customer::where('lead_id', $lead->id)->count());
        $this->get("/admin/leads/{$lead->id}/edit")->assertSee('This lead is already a customer.');
    }

    public function test_an_agent_converts_their_own_lead(): void
    {
        $agent = $this->user('Sales Agent', 'A');
        $lead = $this->lead(['assigned_to' => $agent->id]);
        $this->actingAs($agent);

        $this->post("/admin/leads/{$lead->id}/convert")->assertRedirect();

        $this->assertSame($agent->id, Customer::firstWhere('lead_id', $lead->id)->converted_by);
    }

    public function test_the_whole_walk_from_new_to_won(): void
    {
        $admin = $this->user('Super Admin');
        $this->actingAs($admin);
        $lead = $this->lead();

        $lead->activities()->create(['user_id' => $admin->id, 'type' => 'note', 'body' => 'Wants 3 bed']);
        $lead->activities()->create(['user_id' => $admin->id, 'type' => 'call', 'body' => 'Called, will visit Friday']);
        $lead->tasks()->create(['user_id' => $admin->id, 'title' => 'Send brochure', 'due_at' => now()->addDay()]);
        foreach (['contacted', 'site_visit', 'negotiation'] as $status) {
            $lead->update(['status' => $status]);
        }
        $this->post("/admin/leads/{$lead->id}/convert")->assertRedirect();

        $this->assertSame('won', $lead->fresh()->status);
        $this->assertSame(1, Customer::where('lead_id', $lead->id)->count());
        $this->assertSame(4, $lead->activities()->where('type', 'status_change')->count()); // 3 manual + Won from convert
        $this->assertGreaterThanOrEqual(5, $lead->activities()->count());
    }

    // ---- the panels under the form ----------------------------------------------------------------------------------

    public function test_the_edit_page_shows_the_timeline_and_the_tasks(): void
    {
        $admin = $this->user('Super Admin', 'Boss');
        $lead = $this->lead();
        $this->actingAs($admin);
        $lead->activities()->create(['user_id' => $admin->id, 'type' => 'call', 'body' => 'Called him', 'created_at' => '2026-01-01 10:00:00']);
        $lead->activities()->create(['user_id' => null, 'type' => 'note', 'body' => 'By the system', 'created_at' => '2026-01-02 10:00:00']);
        $lead->tasks()->create(['user_id' => $admin->id, 'title' => 'Send brochure', 'due_at' => '2031-05-06 14:30:00']);
        $lead->tasks()->create(['user_id' => null, 'title' => 'Old task', 'due_at' => '2020-01-01 09:00:00']);
        $lead->tasks()->create(['user_id' => $admin->id, 'title' => 'Finished task', 'due_at' => '2021-01-01 09:00:00', 'done_at' => '2021-01-02 11:15:00']);

        $html = $this->get("/admin/leads/{$lead->id}/edit")->assertOk()
            ->assertSee('Timeline')->assertSee('Add note / call / visit')->assertSee('Add to timeline')->assertSee('What happened')
            ->assertSeeInOrder(['By the system', 'Called him']) // newest first
            ->assertSee('02 Jan 2026 10:00')->assertSee('System')
            ->assertSee('Follow-up tasks')->assertSee('Add follow-up')->assertSee('New follow-up task')
            ->assertSeeInOrder(['Old task', 'Finished task', 'Send brochure']) // by due date
            ->assertSee('06 May 2031 14:30')->assertSee('02 Jan 2021 11:15')->assertSee('Open')
            ->getContent();

        // only the open tasks get "Mark done"; the one that is past due and open is red
        $this->assertSame(2, substr_count($html, 'Mark done'));
        $this->assertMatchesRegularExpression('/text-danger">\s*01 Jan 2020 09:00/', $html);
        $this->assertDoesNotMatchRegularExpression('/text-danger">\s*06 May 2031/', $html);
        $this->assertDoesNotMatchRegularExpression('/text-danger">\s*01 Jan 2021/', $html);
        // the types a person may log by hand (not "Status change")
        $this->assertMatchesRegularExpression('/<select[^>]*name="activity\[type\]"/', $html);
        foreach (['Note', 'Call', 'Email', 'Site visit'] as $type) {
            $this->assertMatchesRegularExpression('/<option value="[a-z_]+"[^>]*>'.$type.'<\/option>/', $html);
        }
        $this->assertDoesNotMatchRegularExpression('/<option value="status_change"/', $html);
        $this->assertMatchesRegularExpression('/<option value="note" selected>/', $html);
    }

    public function test_the_create_page_has_no_panels(): void
    {
        $this->actingAs($this->user('Super Admin'));

        $this->get('/admin/leads/create')->assertOk()->assertDontSee('Follow-up tasks')->assertDontSee('Add note / call / visit');
    }

    public function test_adding_a_note(): void
    {
        $admin = $this->user('Super Admin');
        $lead = $this->lead();
        $this->actingAs($admin);

        $this->post("/admin/leads/{$lead->id}/activities", ['activity' => ['type' => 'visit', 'body' => "Came to the office\nLiked the plan"]])
            ->assertRedirect("/admin/leads/{$lead->id}/edit#timeline");

        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'visit', 'body' => "Came to the office\nLiked the plan", 'user_id' => $admin->id]);
        $this->get("/admin/leads/{$lead->id}/edit")->assertSee('Timeline entry created.')->assertSee('Site visit')->assertSee('Came to the office');
    }

    public function test_a_note_needs_a_body_and_a_type_a_person_may_log(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $lead = $this->lead();
        $edit = "/admin/leads/{$lead->id}/edit";

        $this->from($edit)->post("/admin/leads/{$lead->id}/activities", ['activity' => ['type' => 'note', 'body' => '']])
            ->assertRedirect($edit.'#timeline')->assertSessionHasErrors(['activity.body']);
        $this->from($edit)->post("/admin/leads/{$lead->id}/activities", ['activity' => ['type' => 'status_change', 'body' => 'Sneaky']])
            ->assertSessionHasErrors(['activity.type']);
        $this->from($edit)->post("/admin/leads/{$lead->id}/activities", [])->assertSessionHasErrors(['activity.type', 'activity.body']);
        $this->assertSame(0, $lead->activities()->count());
    }

    public function test_a_failed_note_keeps_what_was_typed_and_does_not_blank_the_lead_form(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $lead = $this->lead(['name' => 'Karim Uddin', 'email' => 'karim@example.com']);
        $edit = "/admin/leads/{$lead->id}/edit";

        $this->from($edit)->post("/admin/leads/{$lead->id}/tasks", ['task' => ['title' => 'Call him back', 'due_at' => '']])->assertSessionHasErrors(['task.due_at']);

        $html = $this->get($edit)->assertOk()->getContent();
        $this->assertStringContainsString('value="Karim Uddin"', $html); // the lead form still has the lead
        $this->assertStringContainsString('value="karim@example.com"', $html);
        $this->assertStringContainsString('value="Call him back"', $html); // and the task form keeps the typed title
        $this->assertStringContainsString('The due field is required.', $html);
        $this->assertMatchesRegularExpression('/<details class="panel-add"\s+open\s*>\s*<summary[^>]*>\s*<svg[^>]*>.*?<\/svg>\s*Add follow-up/s', $html);
        $this->assertStringContainsString('Please fix the highlighted fields.', $html);
    }

    public function test_adding_a_follow_up_task(): void
    {
        $agent = $this->user('Sales Agent', 'Agent');
        $manager = $this->user('Sales Manager', 'Manager');
        $owned = $this->lead(['assigned_to' => $agent->id]);
        $free = $this->lead(['type' => 'career']); // nobody owns career leads
        $this->actingAs($manager);

        $this->post("/admin/leads/{$owned->id}/tasks", ['task' => ['title' => 'Send brochure', 'due_at' => '2031-05-06T14:30']])
            ->assertRedirect("/admin/leads/{$owned->id}/edit#tasks");
        $this->post("/admin/leads/{$free->id}/tasks", ['task' => ['title' => 'Check CV', 'due_at' => '2031-05-07T09:00']]);

        $task = LeadTask::firstWhere('title', 'Send brochure');
        $this->assertSame($agent->id, $task->user_id); // the follow-up belongs to the owner of the lead
        $this->assertSame('2031-05-06 14:30', $task->due_at->format('Y-m-d H:i'));
        $this->assertNull($task->done_at);
        $this->assertSame($manager->id, LeadTask::firstWhere('title', 'Check CV')->user_id); // nobody owns it: the person adding it does
        $this->get("/admin/leads/{$owned->id}/edit")->assertSee('Task created.')->assertSee('Send brochure')->assertSee('Agent');
    }

    public function test_a_task_needs_a_title_and_a_due_date(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $lead = $this->lead();
        $edit = "/admin/leads/{$lead->id}/edit";

        $this->from($edit)->post("/admin/leads/{$lead->id}/tasks", ['task' => ['title' => '', 'due_at' => '']])->assertSessionHasErrors(['task.title', 'task.due_at']);
        $this->from($edit)->post("/admin/leads/{$lead->id}/tasks", ['task' => ['title' => str_repeat('t', 191), 'due_at' => '2031-05-06T14:30']])->assertSessionHasErrors(['task.title']);
        $this->from($edit)->post("/admin/leads/{$lead->id}/tasks", ['task' => ['title' => 'Fine', 'due_at' => 'tomorrow-ish']])->assertSessionHasErrors(['task.due_at']);
        $this->assertSame(0, $lead->tasks()->count());
    }

    public function test_marking_a_task_done(): void
    {
        $admin = $this->user('Super Admin');
        $lead = $this->lead();
        $task = $lead->tasks()->create(['user_id' => $admin->id, 'title' => 'Send brochure', 'due_at' => now()->addDay()]);
        $this->actingAs($admin);

        $this->post("/admin/leads/{$lead->id}/tasks/{$task->id}/done")->assertRedirect("/admin/leads/{$lead->id}/edit#tasks");

        $this->assertNotNull($task->fresh()->done_at);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'note', 'body' => 'Task done: Send brochure', 'user_id' => $admin->id]);
        $html = $this->get("/admin/leads/{$lead->id}/edit")->assertSee('Task marked as done')->getContent();
        $this->assertSame(0, substr_count($html, 'Mark done'));

        // pressing it again (a stale page) does not log it twice
        $this->post("/admin/leads/{$lead->id}/tasks/{$task->id}/done");
        $this->assertSame(1, LeadActivity::where('body', 'Task done: Send brochure')->count());
    }

    public function test_deleting_a_task_asks_first_and_says_deleted(): void
    {
        $agent = $this->user('Sales Agent', 'A');
        $lead = $this->lead(['assigned_to' => $agent->id]);
        $task = $lead->tasks()->create(['user_id' => $agent->id, 'title' => 'Send brochure', 'due_at' => now()->addDay()]);
        $this->actingAs($agent); // an agent may manage the tasks of their own lead

        $url = route('admin.leads.tasks.destroy', ['record' => $lead->id, 'task' => $task->id]);
        $this->get("/admin/leads/{$lead->id}/edit")->assertSee('action="'.$url.'"', false)->assertSee('data-confirm-title="Delete task?"', false);

        $this->delete("/admin/leads/{$lead->id}/tasks/{$task->id}")->assertRedirect("/admin/leads/{$lead->id}/edit#tasks");

        $this->assertNull(LeadTask::find($task->id));
        $this->get("/admin/leads/{$lead->id}/edit")->assertSee('Task deleted.');
    }

    public function test_the_panels_are_closed_to_people_without_crm_access(): void
    {
        $lead = $this->lead();
        $this->actingAs($this->user('Content Editor'));

        $this->post("/admin/leads/{$lead->id}/activities", ['activity' => ['type' => 'note', 'body' => 'x']])->assertForbidden();
        $this->post("/admin/leads/{$lead->id}/tasks", ['task' => ['title' => 'x', 'due_at' => '2031-05-06T14:30']])->assertForbidden();
        $this->post("/admin/leads/{$lead->id}/convert")->assertForbidden();
    }

    public function test_long_timelines_and_task_lists_are_paged(): void
    {
        $admin = $this->user('Super Admin');
        $lead = $this->lead();
        foreach (range(1, 12) as $i) {
            $lead->activities()->create(['user_id' => $admin->id, 'type' => 'note', 'body' => "Entry number {$i}", 'created_at' => now()->subMinutes(100 - $i)]);
            $lead->tasks()->create(['user_id' => $admin->id, 'title' => "Task number {$i}", 'due_at' => now()->addDays($i)]);
        }
        $this->actingAs($admin);

        $this->get("/admin/leads/{$lead->id}/edit")->assertSee('Entry number 12')->assertDontSee('Entry number 2<', false)->assertSee('Task number 1<', false)->assertDontSee('Task number 12')
            ->assertSee('Showing 1 to 10 of 12');
        $this->get("/admin/leads/{$lead->id}/edit?activities_page=2&tasks_page=2")->assertSee('Entry number 2<', false)->assertDontSee('Entry number 12')->assertSee('Task number 12');
    }

    // ---- reminders (console) ----------------------------------------------------------------------------------------

    public function test_a_due_follow_up_is_reminded_once(): void
    {
        $agent = $this->user('Sales Agent');
        $lead = $this->lead(['assigned_to' => $agent->id]);
        $lead->tasks()->create(['user_id' => $agent->id, 'title' => 'Call back', 'due_at' => now()->subMinute()]);
        $lead->tasks()->create(['user_id' => $agent->id, 'title' => 'Later', 'due_at' => now()->addDay()]);
        $before = $agent->notifications()->count();

        $this->artisan('crm:remind')->assertSuccessful();
        $this->artisan('crm:remind')->assertSuccessful();

        $this->assertSame($before + 1, $agent->fresh()->notifications()->count());
        $this->assertNotNull(LeadTask::where('title', 'Call back')->value('reminded_at'));
        $this->assertNull(LeadTask::where('title', 'Later')->value('reminded_at'));
        $notice = $agent->notifications()->latest()->first()->data;
        $this->assertSame('Follow-up due', $notice['title']);
        $this->assertSame(route('admin.leads.edit', ['record' => $lead->id]), $notice['actions'][0]['url']);
    }
}
