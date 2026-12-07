<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Filament\Resources\Users\UserResource;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    private function userWithRole(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_layout_returns_settings_theme_and_menu(): void
    {
        $json = $this->getJson('/api/v1/layout')->assertOk()->json();
        $this->assertSame('#8E8A1F', $json['theme']['colors']['color_accent']);
        $this->assertSame('#8E8A1F', $json['theme']['css_variables']['--site-accent']);
        $this->assertSame('Home', $json['menu'][0]['label']);
        $this->assertSame('About Shanta', $json['menu'][1]['label']);
        $this->assertCount(7, $json['menu'][1]['children']);
    }

    public function test_changing_setting_changes_api(): void
    {
        $this->getJson('/api/v1/layout'); // fills cache
        Setting::put('hotline', '12345', 'contact');
        Setting::put('color_accent', '#AA3300', 'theme');
        $json = $this->getJson('/api/v1/layout')->json();
        $this->assertSame('12345', $json['contact']['hotline']);
        $this->assertSame('#AA3300', $json['theme']['colors']['color_accent']);
    }

    public function test_hide_and_reorder_menu_changes_api(): void
    {
        $this->getJson('/api/v1/layout');
        $about = MenuItem::where('label', 'About Shanta')->first();
        $team = MenuItem::where('label', 'Our Team')->first();
        $story = MenuItem::where('label', 'Our Story')->first();
        $story->update(['is_active' => false]);

        $order = MenuItem::orderBy('sort_order')->pluck('id')->map(fn ($i) => (string) $i)->all();
        $a = array_search((string) $team->id, $order);
        $b = array_search((string) MenuItem::where('label', 'Why Shanta?')->value('id'), $order);
        [$order[$a], $order[$b]] = [$order[$b], $order[$a]];

        $this->actingAs($this->userWithRole('Admin'));
        Livewire::test(ManageMenuItems::class)->call('reorderTable', $order);

        $children = collect($this->getJson('/api/v1/layout')->json('menu.1.children'))->pluck('label')->all();
        $this->assertSame('Why Shanta?', $children[0]);
        $this->assertSame('Our Team', $children[1]);
        $this->assertNotContains('Our Story', $children);
        $this->assertSame($about->id, $team->fresh()->parent_id);
    }

    public function test_content_editor_cannot_open_settings_or_users(): void
    {
        $this->actingAs($this->userWithRole('Content Editor'));
        $this->assertFalse(SiteSettings::canAccess());
        $this->assertFalse(UserResource::canAccess());
        $this->get('/admin/site-settings')->assertRedirect('/admin');
        $this->get('/admin/users')->assertRedirect('/admin');
        $this->get('/admin/menu-items')->assertOk();
    }

    public function test_admin_can_save_settings_page(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        Livewire::test(SiteSettings::class)
            ->fillForm(['hotline' => '77777'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('77777', Setting::map()['hotline']);
    }

    public function test_slider_api_returns_only_active_slides_in_order(): void
    {
        $s = \App\Models\Slider::create(['name' => 'Home hero', 'key' => 'home-hero']);
        $s->slides()->create(['title' => 'B', 'sort_order' => 2]);
        $s->slides()->create(['title' => 'A', 'sort_order' => 1]);
        $s->slides()->create(['title' => 'Hidden', 'sort_order' => 3, 'is_active' => false]);
        $titles = collect($this->getJson('/api/v1/sliders/home-hero')->assertOk()->json('slides'))->pluck('title')->all();
        $this->assertSame(['A', 'B'], $titles);
        $this->getJson('/api/v1/sliders/nope')->assertNotFound();
    }
}
