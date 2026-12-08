<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase4AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel('admin');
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

    public function test_edit_form_saves_sections_as_list(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);
        $p = $this->project();

        $c = Livewire::test(EditProject::class, ['record' => $p->getRouteKey()])
            ->assertSuccessful()
            ->fillForm(['name' => 'Test Tower Two'])
            ->call('save')
            ->assertHasNoFormErrors();

        $p->refresh();
        $this->assertSame('Test Tower Two', $p->name);
        $this->assertTrue(array_is_list($p->sections));
        $this->assertSame('overview', $p->sections[0]['type']);
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);
        $this->project();

        Livewire::test(\App\Filament\Resources\Projects\Pages\ListProjects::class)->assertSuccessful();
        Livewire::test(\App\Filament\Resources\Projects\Pages\CreateProject::class)->assertSuccessful();
        Livewire::test(\App\Filament\Resources\Icons\Pages\ListIcons::class)->assertSuccessful();
        Livewire::test(\App\Filament\Resources\Locations\Pages\ListLocations::class)->assertSuccessful();
        Livewire::test(\App\Filament\Resources\ProjectStatuses\Pages\ListProjectStatuses::class)->assertSuccessful();
        Livewire::test(\App\Filament\Resources\Pages\Pages\ListPages::class)->assertSuccessful();
        Livewire::test(\App\Filament\Resources\Pages\Pages\EditPage::class, ['record' => \App\Models\Page::create(['slug' => 'projects', 'path' => 'projects', 'type' => 'projects_index', 'title' => 'Projects', 'data' => ['header_title' => 'X']])->getRouteKey()])->assertSuccessful();
    }

    public function test_home_builder_saves_blocks(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);
        $blocks = \App\Support\HomeBlocks::canonicalize([
            ['type' => 'statistics', 'value' => ['title' => '<p>Hi <b>there</b></p>', 'stats' => [['title' => 'Years', 'value' => 21, 'prefix' => '', 'suffix' => '+']], 'image' => null]],
            ['type' => 'connect', 'value' => ['title' => 'Connect', 'page_links' => [['title' => 'Clients', 'brief' => 'b', 'detail_url' => '/contact/clients/']]]],
        ]);
        $page = \App\Models\Page::create(['slug' => 'home', 'path' => 'home', 'type' => 'home', 'title' => 'Home', 'blocks' => $blocks]);
        Livewire::test(\App\Filament\Resources\Pages\Pages\EditPage::class, ['record' => $page->getRouteKey()])
            ->assertSuccessful()
            ->call('save')->assertHasNoFormErrors();
        $page->refresh();
        $this->assertTrue(array_is_list($page->blocks));
        $this->assertSame(['stats', 'connect'], array_column($page->blocks, 'type'));
        $this->assertSame('Hi **there**', $page->blocks[0]['data']['heading']);
        $this->assertSame(21, (int) $page->blocks[0]['data']['items'][0]['value']);
        $this->assertSame('/contact/clients', $page->blocks[1]['data']['links'][0]['url']);
        $this->getJson('/api/v1/home')->assertOk()->assertJsonPath('blocks.0.type', 'stats');
    }

    public function test_about_page_builder_and_team_member_forms_save(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);
        $blocks = \App\Support\CmsBlocks::canonicalize([
            ['type' => 'basicpage_banner', 'value' => ['title' => 'Our   Story', 'image' => null]],
            ['type' => 'richtext_block', 'value' => ['text' => '<p data-block-key="x">Hello <script>alert(1)</script><b>world</b></p>']],
            ['type' => 'business_list', 'value' => ['items' => [['title' => 'Retail', 'description' => '', 'image' => null, 'cta' => [['label' => 'Shop', 'link' => ['link' => 'https://x.test']]]]], 'settings' => ['column' => '4']]],
        ]);
        $page = \App\Models\Page::create(['slug' => 'our-story', 'path' => 'about-us/our-story', 'type' => 'basic', 'title' => 'Our Story', 'blocks' => $blocks]);
        \App\Models\Page::create(['slug' => 'about-us', 'path' => 'about-us', 'type' => 'basic', 'title' => 'About Shanta']);
        Livewire::test(\App\Filament\Resources\Pages\Pages\EditPage::class, ['record' => $page->getRouteKey()])
            ->assertSuccessful()->call('save')->assertHasNoFormErrors();
        $page->refresh();
        $this->assertSame(['banner', 'richtext', 'tiles'], array_column($page->blocks, 'type'));
        $this->assertSame('Our Story', $page->blocks[0]['data']['title']);

        $json = $this->getJson('/api/v1/pages/about-us/our-story')->assertOk()->json();
        $this->assertSame('Our Story | About Shanta', $json['seo']['title']);
        $this->assertStringNotContainsString('script', $json['blocks'][1]['data']['text']);
        $this->assertStringNotContainsString('data-block-key', $json['blocks'][1]['data']['text']);
        $this->assertSame('Shop', $json['blocks'][2]['data']['items'][0]['links'][0]['label']);

        $m = \App\Models\TeamMember::create(['slug' => 'a-b', 'name' => 'A B', 'designation' => 'DIRECTOR', 'group' => 'board', 'is_published' => true, 'sort_order' => 1, 'bio' => 'One.\nTwo.']);
        Livewire::test(\App\Filament\Resources\TeamMembers\Pages\EditTeamMember::class, ['record' => $m->getRouteKey()])
            ->assertSuccessful()->fillForm(['designation' => 'CHAIRMAN'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('CHAIRMAN', $m->fresh()->designation);
        Livewire::test(\App\Filament\Resources\TeamMembers\Pages\ListTeamMembers::class)->assertSuccessful();
    }

    public function test_page_header_edit_keeps_other_data(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);
        $page = \App\Models\Page::create(['slug' => 'projects', 'path' => 'projects', 'type' => 'projects_index', 'title' => 'Projects', 'data' => ['header_title' => 'Old', 'extra' => 'keep']]);
        Livewire::test(\App\Filament\Resources\Pages\Pages\EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['data.header_title' => 'New heading'])->call('save')->assertHasNoFormErrors();
        $page->refresh();
        $this->assertSame('New heading', $page->data['header_title']);
        $this->assertSame('keep', $page->data['extra'] ?? null);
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
