<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdmin();
    }

    public function test_content_editor_cannot_open_settings_or_users(): void
    {
        $this->signInAs('Content Editor');

        $this->get('/admin/site-settings')->assertRedirect('/admin');
        $this->get('/admin/users')->assertRedirect('/admin');
        $this->get('/admin/menu-items')->assertOk();
    }

    public function test_the_menu_lists_settings_only_for_admins(): void
    {
        $this->signInAs('Admin');
        $this->get('/admin')->assertSee('Site settings');

        auth()->logout();
        $this->signInAs('Content Editor');
        $this->get('/admin')->assertDontSee('Site settings');
    }

    public function test_admin_can_save_settings_page(): void
    {
        $this->signInAs('Admin');

        $this->put('/admin/site-settings', ['hotline' => '77777', '_tab' => 'theme'])
            ->assertRedirect(route('admin.site-settings', ['tab' => 'theme']));

        $this->assertSame('77777', Setting::map()['hotline']);
        $this->get('/admin/site-settings?tab=theme')->assertSee('Settings saved')->assertSee('77777');
        $this->getJson('/api/v1/layout')->assertOk();
    }

    public function test_every_key_of_the_groups_is_written_and_empty_ones_become_empty_text(): void
    {
        $this->signInAs('Admin');
        Setting::put('tagline', 'Old tagline', 'contact');

        $this->put('/admin/site-settings', ['hotline' => '123'])->assertSessionHasNoErrors();

        $map = Setting::map();
        $this->assertSame('', $map['tagline']);
        $this->assertSame('contact', Setting::where('key', 'tagline')->value('group'));
        $this->assertSame('theme', Setting::where('key', 'color_accent')->value('group'));
    }

    public function test_seo_fields_save_from_site_settings(): void
    {
        $this->signInAs('Admin');

        $this->put('/admin/site-settings', [
            'title_suffix' => '| Pilestone', 'twitter_handle' => '@pilestone', 'bing_verification' => 'bing-code',
            'robots_txt' => "User-agent: *\nDisallow: /private",
        ])->assertSessionHasNoErrors();

        $this->assertSame('| Pilestone', Setting::map()['title_suffix']);
        $this->getJson('/api/v1/seo/robots')->assertJsonPath('custom', true);
        $this->getJson('/api/v1/layout')->assertJsonPath('site.bing_verification', 'bing-code');
    }

    public function test_web_addresses_and_emails_are_checked(): void
    {
        $this->signInAs('Admin');

        $this->from('/admin/site-settings')->put('/admin/site-settings', ['facebook' => 'not a url', 'email' => 'nope'])
            ->assertRedirect('/admin/site-settings')
            ->assertSessionHasErrors(['facebook', 'email']);
    }

    public function test_logo_paths_cannot_leave_the_public_disk(): void
    {
        $this->signInAs('Admin');

        $this->from('/admin/site-settings')->put('/admin/site-settings', ['logo_light' => '../../.env'])
            ->assertSessionHasErrors('logo_light');
    }

    public function test_the_form_comes_as_one_json_field_too(): void
    {
        $this->signInAs('Admin');

        $this->put('/admin/site-settings', ['_form' => json_encode(['hotline' => ' 555 ', 'color_accent' => '#112233'])])
            ->assertSessionHasNoErrors();

        $this->assertSame('555', Setting::map()['hotline']);
        $this->assertSame('#112233', Setting::map()['color_accent']);
    }
}
