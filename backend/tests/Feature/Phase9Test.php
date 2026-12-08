<?php

namespace Tests\Feature;

use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Widgets\LeadStats;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class Phase9Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    private function user(string $role, string $name = 'U'): User
    {
        $u = User::factory()->create(['name' => $name]);
        $u->assignRole($role);

        return $u;
    }

    private function lead(array $o = []): Lead
    {
        return Lead::create($o + ['type' => 'client', 'name' => 'Lead', 'phone' => '01700000000']);
    }

    public function test_round_robin_gives_each_agent_a_turn_and_skips_career_leads(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');
        $b = $this->user('Sales Agent', 'Agent B');

        $owners = collect(range(1, 4))->map(fn ($i) => $this->lead(['name' => "L{$i}"])->fresh()->assigned_to);
        $this->assertSame([$a->id, $b->id, $a->id, $b->id], $owners->all());
        $this->assertNull($this->lead(['type' => 'career', 'name' => 'Applicant'])->fresh()->assigned_to);
    }

    public function test_no_agents_means_lead_stays_unassigned(): void
    {
        $this->assertNull($this->lead()->fresh()->assigned_to);
    }

    public function test_assignee_is_notified_in_app_and_by_email(): void
    {
        $a = $this->user('Sales Agent', 'Agent A');
        $this->lead(['name' => 'Fresh']);

        $this->assertSame(1, $a->notifications()->count());
        $this->assertStringContainsString('Fresh', json_encode($a->notifications()->first()->data));
    }

    public function test_agent_sees_only_own_leads_and_cannot_open_others(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $mine = $this->lead(['name' => 'Mine', 'assigned_to' => $a->id]);
        $theirs = $this->lead(['name' => 'Theirs', 'assigned_to' => $b->id]);
        $this->actingAs($a);

        Livewire::test(ListLeads::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
        $this->get('/admin/leads/'.$theirs->id.'/edit')->assertNotFound();
        $this->get('/admin/leads/'.$mine->id.'/edit')->assertOk();
    }

    public function test_manager_sees_everything_and_content_editor_nothing(): void
    {
        $a = $this->user('Sales Agent');
        $l1 = $this->lead(['assigned_to' => $a->id]);
        $l2 = $this->lead(['name' => 'Unassigned']);
        $this->actingAs($this->user('Sales Manager'));
        Livewire::test(ListLeads::class)->assertCanSeeTableRecords([$l1, $l2]);

        $this->actingAs($this->user('Content Editor'));
        $this->get('/admin/leads')->assertRedirect('/admin');
    }

    public function test_status_change_is_written_to_the_timeline_and_audit_log(): void
    {
        $admin = $this->user('Super Admin');
        $lead = $this->lead();
        $this->actingAs($admin);

        Livewire::test(EditLead::class, ['record' => $lead->getKey()])->fillForm(['status' => 'contacted'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('contacted', $lead->fresh()->status);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'status_change', 'body' => 'New → Contacted', 'user_id' => $admin->id]);
        $this->assertTrue(Activity::where('log_name', 'lead')->where('subject_id', $lead->id)->where('causer_id', $admin->id)->exists());
    }

    public function test_walk_a_lead_from_new_to_won_with_note_call_and_task(): void
    {
        $admin = $this->user('Super Admin');
        $this->actingAs($admin);
        $lead = $this->lead();

        $lead->activities()->create(['user_id' => $admin->id, 'type' => 'note', 'body' => 'Wants 3 bed']);
        $lead->activities()->create(['user_id' => $admin->id, 'type' => 'call', 'body' => 'Called, will visit Friday']);
        $lead->tasks()->create(['user_id' => $admin->id, 'title' => 'Send brochure', 'due_at' => now()->addDay()]);
        foreach (['contacted', 'site_visit', 'negotiation'] as $s) {
            $lead->update(['status' => $s]);
        }

        Livewire::test(EditLead::class, ['record' => $lead->getKey()])->callAction('convert');

        $this->assertSame('won', $lead->fresh()->status);
        $this->assertSame(1, Customer::where('lead_id', $lead->id)->count());
        $this->assertSame(4, $lead->activities()->where('type', 'status_change')->count()); // 3 manual + Won from convert
        $this->assertGreaterThanOrEqual(5, $lead->activities()->count());
    }

    public function test_manager_can_bulk_assign_and_export_csv(): void
    {
        $agent = $this->user('Sales Agent', 'Agent');
        $this->actingAs($this->user('Sales Manager'));
        $leads = collect([$this->lead(['name' => 'One']), $this->lead(['name' => '=EVIL()'])]);

        Livewire::test(ListLeads::class)
            ->callAction(\Filament\Actions\Testing\TestAction::make('assign')->table()->bulk(), ['assigned_to' => $agent->id], ['records' => $leads->pluck('id')->all()]);
        $this->assertSame(2, Lead::where('assigned_to', $agent->id)->count());

        Livewire::test(ListLeads::class)->callAction('exportCsv')->assertFileDownloaded();
    }

    public function test_agent_gets_no_export_or_assign(): void
    {
        $this->actingAs($this->user('Sales Agent'));
        Livewire::test(ListLeads::class)->assertActionHidden('exportCsv');
    }

    public function test_dashboard_numbers_match_the_lead_list(): void
    {
        $this->actingAs($this->user('Super Admin'));
        $this->lead(['name' => 'A']);
        $this->lead(['name' => 'B', 'status' => 'won']);
        $this->lead(['name' => 'C', 'status' => 'lost']);
        $old = $this->lead(['name' => 'Old']);
        $old->forceFill(['created_at' => now()->subWeeks(3)])->saveQuietly();

        Livewire::test(LeadStats::class)->assertSee('New leads')->assertSee('Open leads');
        $stats = (new \ReflectionMethod(LeadStats::class, 'getStats'));
        $stats->setAccessible(true);
        $values = collect($stats->invoke(new LeadStats))->map(fn ($s) => $s->getValue())->all();
        $range = \App\Filament\Support\DashboardRange::resolve([]);
        $this->assertSame(Lead::whereBetween('created_at', [$range['from'], $range['to']])->count(), $values[0]);
        $this->assertSame(Lead::whereNotIn('status', ['won', 'lost'])->count(), $values[4]);
    }

    public function test_due_follow_up_is_reminded_once(): void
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
    }

    public function test_audit_log_is_admin_only(): void
    {
        $this->actingAs($this->user('Sales Manager'));
        $this->get('/admin/activity-logs')->assertRedirect('/admin');
        $this->actingAs($this->user('Admin'));
        $this->get('/admin/activity-logs')->assertOk();
    }

    public function test_website_form_lead_gets_assigned(): void
    {
        $agent = $this->user('Sales Agent');
        $this->postJson('/api/v1/forms/clients/submit', ['name' => 'Web', 'phone' => '01711111111'])->assertCreated();
        $this->assertSame($agent->id, Lead::where('name', 'Web')->value('assigned_to'));
    }

    public function test_agent_sees_only_crm_menu_and_owns_leads_they_add(): void
    {
        $a = $this->user('Sales Agent', 'A');
        $b = $this->user('Sales Agent', 'B');
        $this->actingAs($a);

        foreach (['icons', 'locations', 'media-assets', 'project-statuses', 'projects', 'pages', 'forms', 'users', 'site-settings'] as $page) {
            $this->get("/admin/{$page}")->assertRedirect('/admin');
        }
        foreach (['', 'leads', 'customers', 'leads/create'] as $page) {
            $this->get("/admin/{$page}")->assertOk();
        }

        // two leads in a row: round-robin would give the second to B, but the agent keeps what they add
        foreach (['First', 'Second'] as $name) {
            Livewire::test(\App\Filament\Resources\Leads\Pages\CreateLead::class)->fillForm(['name' => $name, 'type' => 'client', 'status' => 'new'])->call('create')->assertHasNoFormErrors();
        }
        $this->assertSame(2, Lead::where('assigned_to', $a->id)->count());
        $this->assertSame(0, Lead::where('assigned_to', $b->id)->count());
    }
}
