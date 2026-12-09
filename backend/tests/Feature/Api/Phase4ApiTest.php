<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function project(): Project
    {
        $status = ProjectStatus::create(['name' => 'Ongoing', 'slug' => 'ongoing', 'sort_order' => 1]);

        $loc = \App\Models\Location::create(['name' => 'Gulshan', 'slug' => 'gulshan', 'sort_order' => 1]);

        return Project::create([
            'location_id' => $loc->id,
            'name' => 'Test Tower', 'slug' => 'test-tower', 'status_id' => $status->id,
            'layout' => 'platinum', 'is_published' => true, 'address' => 'Road 1, Gulshan',
            'sections' => [['id' => 'a1', 'type' => 'overview', 'data' => ['title' => 'At a glance', 'stats' => [], 'facts' => []]]],
        ]);
    }

    public function test_api_lists_and_creates_inquiry(): void
    {
        $p = $this->project();
        $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/projects/test-tower')->assertOk()->assertJsonPath('name', 'Test Tower');
        $this->getJson('/api/v1/projects/nope')->assertNotFound();

        $this->postJson('/api/v1/projects/test-tower/inquiry', [
            'name' => 'A Person', 'phone' => '+8801711111111', 'email' => 'a@example.com', 'message' => 'Hi',
        ])->assertCreated();
        $this->assertDatabaseHas('leads', ['project_id' => $p->id, 'name' => 'A Person']);

        // honeypot
        $this->postJson('/api/v1/projects/test-tower/inquiry', [
            'name' => 'Bot', 'phone' => '+8801711111111', 'website' => 'x',
        ]);
        $this->assertDatabaseMissing('leads', ['name' => 'Bot']);
    }

    public function test_icon_svg_is_sanitized(): void
    {
        $i = \App\Models\Icon::create(['key' => 'x', 'label' => 'X', 'svg' => '<svg onload="a()"><script>alert(1)</script><path d="M0"/></svg>']);
        $this->assertStringNotContainsString('script', $i->svg);
        $this->assertStringNotContainsString('onload', $i->svg);
        $this->assertStringContainsString('<path', $i->svg);
    }
}
