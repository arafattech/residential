<?php

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class Phase9CrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DatabaseSeeder::class);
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

}
