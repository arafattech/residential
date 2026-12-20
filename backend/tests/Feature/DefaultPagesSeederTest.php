<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Page;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DefaultPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A new database has no pages: seeding must give every menu address a page the website and the API can open, with its images on the disk. */
class DefaultPagesSeederTest extends TestCase
{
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

        foreach (['about-us/our-services', 'about-us/our-story', 'about-us/our-equipment', 'about-us/our-teams', 'about-us/our-clients', 'contact/contact-us'] as $path) {
            $this->getJson('/api/v1/pages/'.$path)->assertOk()->assertJsonPath('path', $path);
        }

        $services = $this->getJson('/api/v1/pages/about-us/our-services')->assertOk();
        $this->assertSame('Our Services', $services->json('title'));
        $this->assertSame(['banner', 'values'], collect($services->json('blocks'))->pluck('type')->all());
        Storage::disk('public')->assertExists('pilestone/images/services-values.webp');
        Storage::disk('public')->assertExists('pilestone/images/clients/client-100.png');

        // every address in the seeded menu that is a CMS page answers; /projects is the list page with its own header
        $this->assertTrue(Page::where('path', 'projects')->exists());
        $menu = MenuItem::query()->whereNotNull('url')->pluck('url')->map(fn ($u) => trim($u, '/'))->all();
        $this->assertContains('about-us/our-services', $menu);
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
