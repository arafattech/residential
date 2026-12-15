<?php

namespace Tests\Feature\Api;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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
        $this->assertSame('About Pilestone', $json['menu'][1]['label']);
        $this->assertCount(5, $json['menu'][1]['children']);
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

    /** The website never read a separate list of sliders: every slider is a section of a page, project or news post. */
    public function test_there_is_no_separate_slider_list_any_more(): void
    {
        $this->getJson('/api/v1/sliders/home-hero')->assertNotFound();
        $this->assertFalse(Schema::hasTable('sliders'));
        $this->assertFalse(Schema::hasTable('slides'));
    }
}
