<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Models\Location;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;
use App\Support\Html;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class Phase10Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel('admin');
        Cache::flush();
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    private function project(string $slug = 'gulshan-tower', array $extra = []): Project
    {
        $loc = Location::firstOrCreate(['slug' => 'gulshan'], ['name' => 'Gulshan']);
        $status = ProjectStatus::firstOrCreate(['slug' => 'ongoing'], ['name' => 'Ongoing']);

        return Project::create($extra + ['slug' => $slug, 'name' => 'Gulshan Tower', 'status_id' => $status->id, 'location_id' => $loc->id, 'is_published' => true]);
    }

    public function test_redirect_paths_are_normalised(): void
    {
        $this->assertSame('/old-page', Redirect::normalize('old-page/'));
        $this->assertSame('/old-page', Redirect::normalize('https://x.test/old-page/?a=1'));
        $this->assertSame('/', Redirect::normalize(''));
        $r = Redirect::create(['from_path' => 'Some/Path/', 'to_url' => '/projects']);
        $this->assertSame('/Some/Path', $r->from_path);
    }

    public function test_redirect_api_lists_only_active_rules(): void
    {
        Redirect::create(['from_path' => '/a', 'to_url' => '/b', 'status_code' => 301]);
        Redirect::create(['from_path' => '/c', 'to_url' => 'https://example.com/d', 'status_code' => 302]);
        Redirect::create(['from_path' => '/off', 'to_url' => '/z', 'is_active' => false]);

        $json = $this->getJson('/api/v1/redirects')->assertOk()->json();
        $this->assertCount(2, $json);
        $this->assertContains(['from' => '/a', 'to' => '/b', 'status' => 301], $json);
        $this->assertContains(['from' => '/c', 'to' => 'https://example.com/d', 'status' => 302], $json);
    }

    public function test_saving_a_redirect_refreshes_the_list_at_once(): void
    {
        $this->getJson('/api/v1/redirects')->assertExactJson([]);
        Redirect::create(['from_path' => '/x', 'to_url' => '/y']);
        $this->getJson('/api/v1/redirects')->assertJsonCount(1);
    }

    public function test_changing_a_slug_adds_a_301_from_the_old_address(): void
    {
        $p = $this->project();
        $p->update(['slug' => 'gulshan-tower-2']);
        $this->assertDatabaseHas('redirects', ['from_path' => '/projects/gulshan-tower', 'to_url' => '/projects/gulshan-tower-2', 'status_code' => 301]);

        // a second change keeps one hop: the first rule now points to the newest address
        $p->update(['slug' => 'gulshan-tower-3']);
        $this->assertDatabaseHas('redirects', ['from_path' => '/projects/gulshan-tower', 'to_url' => '/projects/gulshan-tower-3']);
        $this->assertDatabaseHas('redirects', ['from_path' => '/projects/gulshan-tower-2', 'to_url' => '/projects/gulshan-tower-3']);

        // going back to an old address removes the rule that pointed away from it
        $p->update(['slug' => 'gulshan-tower']);
        $this->assertDatabaseMissing('redirects', ['from_path' => '/projects/gulshan-tower']);
    }

    public function test_news_slug_change_redirects_too(): void
    {
        $n = NewsPost::create(['slug' => 'old-news', 'title' => 'N', 'kind' => 'news', 'published_at' => now()->subDay()]);
        $n->update(['slug' => 'new-news']);
        $this->assertDatabaseHas('redirects', ['from_path' => '/news-events/old-news', 'to_url' => '/news-events/new-news']);
    }

    public function test_editing_other_fields_adds_no_redirect(): void
    {
        $this->project()->update(['name' => 'Renamed']);
        $this->assertSame(0, Redirect::count());
    }

    public function test_robots_default_and_custom(): void
    {
        $this->getJson('/api/v1/seo/robots')->assertOk()->assertJsonPath('custom', false)
            ->assertJsonPath('text', fn ($t) => str_contains($t, 'Disallow: /admin') && str_contains($t, 'Disallow: /api/'));

        Setting::put('robots_txt', "User-agent: *\nDisallow: /private", 'seo');
        $this->getJson('/api/v1/seo/robots')->assertJsonPath('custom', true)
            ->assertJsonPath('text', "User-agent: *\nDisallow: /private\n");
    }

    public function test_sitemap_lists_published_content_only(): void
    {
        $this->project('visible');
        $this->project('hidden', ['is_published' => false]);
        $this->project('later', ['published_at' => now()->addWeek()]);
        NewsPost::create(['slug' => 'a-news', 'title' => 'A', 'kind' => 'news', 'published_at' => now()->subDay()]);
        NewsPost::create(['slug' => 'a-blog', 'title' => 'B', 'kind' => 'blog', 'published_at' => now()->subDay()]);
        NewsPost::create(['slug' => 'future', 'title' => 'F', 'kind' => 'news', 'published_at' => now()->addDay()]);

        $json = $this->getJson('/api/v1/seo/sitemap')->assertOk()->json();
        $this->assertSame(['/projects/visible'], array_column($json['projects'], 'path'));
        $this->assertSame(['/news-events/a-news'], array_column($json['news'], 'path'));
        $this->assertSame(['/projects/location/gulshan'], array_column($json['locations'], 'path'));
        $this->assertNotNull($json['projects'][0]['lastmod']);
    }

    public function test_paths_api_has_every_public_address_and_nothing_else(): void
    {
        $this->project('visible');
        $this->project('hidden', ['is_published' => false]);
        NewsPost::create(['slug' => 'a-blog', 'title' => 'B', 'kind' => 'blog', 'published_at' => now()->subDay()]);
        Page::create(['slug' => 'home', 'path' => 'home', 'type' => 'home', 'title' => 'Home', 'blocks' => [['id' => 'a', 'type' => 'hero', 'data' => []]], 'is_published' => true]);

        $paths = $this->getJson('/api/v1/seo/paths')->assertOk()->json();
        $this->assertContains('/projects/visible', $paths);
        $this->assertContains('/news-events/a-blog', $paths);
        $this->assertContains('/projects/location/gulshan', $paths);
        $this->assertNotContains('/projects/hidden', $paths);
        $this->assertNotContains('/home', $paths); // the home page lives at /
    }

    public function test_new_content_is_in_the_paths_list_without_waiting(): void
    {
        $this->assertNotContains('/projects/fresh', $this->getJson('/api/v1/seo/paths')->json());
        $this->project('fresh');
        $this->assertContains('/projects/fresh', $this->getJson('/api/v1/seo/paths')->json());
    }

    public function test_seo_settings_reach_the_layout_api(): void
    {
        Setting::put('title_suffix', '| Shanta Holdings', 'seo');
        Setting::put('bing_verification', 'abc123', 'seo');
        Setting::put('twitter_handle', '@shanta', 'seo');

        $this->getJson('/api/v1/layout')->assertOk()
            ->assertJsonPath('site.title_suffix', '| Shanta Holdings')
            ->assertJsonPath('site.bing_verification', 'abc123')
            ->assertJsonPath('site.twitter_handle', '@shanta')
            ->assertJsonPath('site.og_default_image', null);
    }

    public function test_description_text_keeps_a_space_between_blocks(): void
    {
        $this->assertSame('Source: X Date: Y', Html::text('<p>Source: X</p><p>Date: Y</p>'));
        $this->assertSame('one two', Html::text('one<br>two'));
    }

    public function test_redirect_admin_roles(): void
    {
        $this->actingAs($this->user('Content Editor'));
        Livewire::test(ListRedirects::class)->assertOk();

        $this->actingAs($this->user('Sales Agent'));
        $this->get('/admin/redirects')->assertRedirect('/admin');
    }

    public function test_admin_can_add_a_redirect_and_bad_input_is_refused(): void
    {
        $this->actingAs($this->user('Admin'));
        Livewire::test(CreateRedirect::class)
            ->fillForm(['from_path' => 'old-thing', 'to_url' => '/projects'])
            ->call('create')->assertHasFormErrors(['from_path']);
        Livewire::test(CreateRedirect::class)
            ->fillForm(['from_path' => '/old-thing/', 'to_url' => 'javascript:alert(1)'])
            ->call('create')->assertHasFormErrors(['to_url']);
        Livewire::test(CreateRedirect::class)
            ->fillForm(['from_path' => '/old-thing/', 'to_url' => '/projects', 'status_code' => 301])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('redirects', ['from_path' => '/old-thing', 'to_url' => '/projects']);
    }

    public function test_seo_fields_save_from_site_settings(): void
    {
        $this->actingAs($this->user('Admin'));
        Livewire::test(SiteSettings::class)
            ->fillForm(['title_suffix' => '| Shanta', 'twitter_handle' => '@shanta', 'bing_verification' => 'bing-code', 'robots_txt' => "User-agent: *\nDisallow: /private"])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame('| Shanta', Setting::map()['title_suffix']);
        $this->getJson('/api/v1/seo/robots')->assertJsonPath('custom', true);
        $this->getJson('/api/v1/layout')->assertJsonPath('site.bing_verification', 'bing-code');
    }
}
