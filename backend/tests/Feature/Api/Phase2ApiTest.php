<?php

namespace Tests\Feature\Api;

use App\Models\MenuItem;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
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
