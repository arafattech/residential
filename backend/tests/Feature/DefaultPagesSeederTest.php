<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Page;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DefaultPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** A new database has no pages: seeding must give every menu address a page the website and the API can open, with its images on the disk. */
class DefaultPagesSeederTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    public function test_seeding_creates_the_home_page_and_copies_its_images(): void
    {
        Storage::fake('public');

        $this->seed(DefaultPagesSeeder::class);

        $page = Page::where('slug', 'home')->firstOrFail();
        $this->assertSame('home', $page->type);
        $this->assertTrue($page->is_published);
        $this->assertSame(
            ['hero', 'intro', 'featured_projects', 'stats', 'projects_map', 'businesses', 'connect'],
            collect($page->blocks)->pluck('type')->all(),
        );

        foreach (['home/home-slider-1.webp', 'home/home-slider-4.webp', 'pilestone/images/drilling-rig-connect.webp'] as $path) {
            Storage::disk('public')->assertExists($path);
        }

        $api = $this->getJson('/api/v1/home')->assertOk();
        $this->assertSame('Strong foundations', $api->json('blocks.0.data.title'));
        $this->assertCount(4, $api->json('blocks.0.data.slides'));
        $this->assertStringContainsString('/storage/home/home-slider-1.webp', $api->json('blocks.0.data.slides.0.image.url'));
    }

    public function test_every_page_the_home_page_and_the_menu_link_to_opens(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        foreach (['about-us/our-services', 'about-us/our-story', 'about-us/our-equipment', 'about-us/our-teams', 'about-us/our-clients', 'contact/contact-us', 'privacy-policy'] as $path) {
            $this->getJson('/api/v1/pages/'.$path)->assertOk()->assertJsonPath('path', $path);
        }

        $services = $this->getJson('/api/v1/pages/about-us/our-services')->assertOk();
        $this->assertSame('Our Services', $services->json('title'));
        $this->assertSame(['banner', 'values'], collect($services->json('blocks'))->pluck('type')->all());
        Storage::disk('public')->assertExists('pilestone/images/services-values.webp');
        Storage::disk('public')->assertExists('pilestone/images/clients/client-100.png');

        // every address of the seeded menu that is a CMS page answers (career, news and the project lists have their own routes)
        $menu = MenuItem::query()->whereNotNull('url')->pluck('url')->map(fn ($u) => trim($u, '/'));
        foreach ($menu->filter(fn ($u) => str_starts_with($u, 'about-us/') || str_starts_with($u, 'contact/') || $u === 'privacy-policy') as $address) {
            $this->getJson('/api/v1/pages/'.$address)->assertOk();
        }
        $this->assertTrue(Page::where('path', 'projects')->exists());
    }

    public function test_the_seeded_pages_can_be_edited_and_deleted_in_the_admin_like_a_page_made_there(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $this->signInAs('Super Admin');

        $custom = Page::where('type', 'basic')->get();
        $this->assertCount(7, $custom); // Who We Are, Services, Equipment, Team, Clients, Contact Us, Privacy Policy
        foreach ($custom as $page) {
            $this->get("/admin/pages/{$page->id}/edit")->assertOk()->assertSee('Delete page?');
        }

        // Home and the Projects list are the site's own pages: editable, never deletable
        $home = Page::where('slug', 'home')->firstOrFail();
        $this->get("/admin/pages/{$home->id}/edit")->assertOk()->assertDontSee('Delete page?');
        $this->delete("/admin/pages/{$home->id}")->assertForbidden();

        $services = Page::where('path', 'about-us/our-services')->firstOrFail();
        $this->delete("/admin/pages/{$services->id}")->assertRedirect('/admin/pages');
        $this->assertNull(Page::find($services->id));
        $this->assertFalse(MenuItem::query()->get()->contains(fn ($i) => trim((string) $i->url, '/') === 'about-us/our-services'));
    }

    public function test_running_it_again_never_touches_a_page_the_admin_edited(): void
    {
        Storage::fake('public');
        $this->seed(DefaultPagesSeeder::class);
        Page::where('slug', 'home')->update(['title' => 'Edited in admin']);
        $count = Page::count();

        $this->seed(DefaultPagesSeeder::class);

        $this->assertSame($count, Page::count());
        $this->assertSame('Edited in admin', Page::where('slug', 'home')->value('title'));
    }
}
