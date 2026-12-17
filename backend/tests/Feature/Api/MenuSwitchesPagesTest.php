<?php

namespace Tests\Feature\Api;

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WatchesRevalidation;
use Tests\TestCase;

/**
 * "Show in menu" off means the page is off too: the link leaves the menu AND the address answers "not found" (the
 * page API, the lists the site is built from, the sitemap), so typing the address no longer opens it.
 */
class MenuSwitchesPagesTest extends TestCase
{
    use RefreshDatabase;
    use WatchesRevalidation;

    private function page(string $path, array $extra = []): Page
    {
        return Page::create($extra + [
            'slug' => basename($path), 'path' => $path, 'type' => 'basic', 'title' => ucfirst(basename($path)), 'is_published' => true,
            'blocks' => [['id' => 'b1', 'type' => 'banner', 'data' => ['title' => 'Hello']]],
        ]);
    }

    private function item(string $label, ?string $url, array $extra = []): MenuItem
    {
        return MenuItem::create($extra + ['menu' => 'main', 'label' => $label, 'url' => $url, 'is_active' => true, 'sort_order' => (int) MenuItem::max('sort_order') + 1]);
    }

    private function opens(string $path): bool
    {
        return $this->getJson('/api/v1/pages/'.$path)->status() === 200;
    }

    public function test_a_page_is_not_found_while_its_menu_item_is_off(): void
    {
        $this->page('about-us/our-story');
        $story = $this->item('Our Story', '/about-us/our-story');
        $this->assertTrue($this->opens('about-us/our-story'));

        $story->update(['is_active' => false]);
        $this->getJson('/api/v1/pages/about-us/our-story')->assertNotFound();

        $story->update(['is_active' => true]);
        $this->assertTrue($this->opens('about-us/our-story'));
    }

    public function test_the_page_leaves_every_list_the_site_is_built_from(): void
    {
        $this->page('about-us/our-story');
        $this->page('about-us/why-pilestone');
        $story = $this->item('Our Story', '/about-us/our-story');
        $this->item('Why Pilestone?', '/about-us/why-pilestone');
        $this->getJson('/api/v1/seo/paths'); // fills the cache the proxy reads

        $story->update(['is_active' => false]);

        $this->assertSame(['about-us/why-pilestone'], array_column($this->getJson('/api/v1/pages-paths')->json(), 'path'));
        $this->assertSame(['/about-us/why-pilestone'], $this->getJson('/api/v1/seo/paths')->json());
        $this->assertSame(['/about-us/why-pilestone'], array_column($this->getJson('/api/v1/seo/sitemap')->json('pages'), 'path'));
        $this->assertSame(['/about-us/our-story'], $this->getJson('/api/v1/seo/off-paths')->assertOk()->json());

        $story->update(['is_active' => true]);
        $this->assertSame([], $this->getJson('/api/v1/seo/off-paths')->json());
        $this->assertContains('/about-us/our-story', $this->getJson('/api/v1/seo/paths')->json());
    }

    public function test_a_page_without_a_menu_item_is_left_alone(): void
    {
        $this->page('privacy-policy');
        $this->item('Home', '/');
        $this->item('Our Story', '/about-us/our-story', ['is_active' => false]);

        $this->assertTrue($this->opens('privacy-policy'));
        $this->assertSame(['/about-us/our-story'], $this->getJson('/api/v1/seo/off-paths')->json());
    }

    public function test_switching_a_parent_off_takes_its_sub_menu_pages_with_it(): void
    {
        $this->page('about-us/our-story');
        $about = $this->item('About Pilestone', null);
        $this->item('Our Story', '/about-us/our-story', ['parent_id' => $about->id]); // the item itself stays on
        $this->assertTrue($this->opens('about-us/our-story'));

        $about->update(['is_active' => false]);

        $this->getJson('/api/v1/pages/about-us/our-story')->assertNotFound();
        $this->assertSame(['/about-us/our-story'], $this->getJson('/api/v1/seo/off-paths')->json());
    }

    public function test_an_address_stays_open_while_any_item_for_it_still_shows(): void
    {
        $this->page('contact/contact-us');
        $first = $this->item('Contact', '/contact/contact-us');
        $second = $this->item('Write to us', '/contact/contact-us');

        $first->update(['is_active' => false]);
        $this->assertTrue($this->opens('contact/contact-us'));

        $second->update(['is_active' => false]);
        $this->assertFalse($this->opens('contact/contact-us'));
    }

    public function test_the_address_is_matched_whatever_its_case_slashes_or_query(): void
    {
        $this->page('about-us/our-story');
        $this->item('Our Story', '/About-Us/Our-Story/?utm=menu#top', ['is_active' => false]);

        $this->assertFalse($this->opens('about-us/our-story'));
        $this->assertSame(['/about-us/our-story'], $this->getJson('/api/v1/seo/off-paths')->json());
    }

    public function test_home_web_addresses_and_anchors_are_never_switched_off(): void
    {
        $this->item('Home', '/', ['is_active' => false]);
        $this->item('Facebook', 'https://facebook.com/pilestone', ['is_active' => false]);
        $this->item('Same host', '//cdn.test/x', ['is_active' => false]);
        $this->item('Top', '#top', ['is_active' => false]);
        $this->item('No link', null, ['is_active' => false]);
        $this->item('Empty', '', ['is_active' => false]);

        $this->assertSame([], MenuItem::offPaths());
        $this->assertSame([], $this->getJson('/api/v1/seo/off-paths')->json());
        $this->assertSame('about-us/our-story', MenuItem::addressOf(' /About-Us/Our-Story/ '));
        $this->assertSame('', MenuItem::addressOf('/'));
        $this->assertSame('', MenuItem::addressOf('/?x=1'));
    }

    public function test_a_page_that_is_not_published_stays_hidden_even_with_its_item_on(): void
    {
        $this->page('about-us/our-story', ['is_published' => false]);
        $this->item('Our Story', '/about-us/our-story');

        $this->assertFalse($this->opens('about-us/our-story'));
        $this->assertSame([], $this->getJson('/api/v1/seo/off-paths')->json());
    }

    public function test_built_in_pages_without_a_page_row_are_listed_as_off_too(): void
    {
        $this->item('Careers', '/career', ['is_active' => false]);
        $this->item('Ongoing', '/projects/ongoing', ['is_active' => false]);
        $this->item('News', '/news-events');

        $this->assertEqualsCanonicalizing(['/career', '/projects/ongoing'], $this->getJson('/api/v1/seo/off-paths')->json());
    }

    public function test_deleting_the_menu_item_gives_the_page_back(): void
    {
        $this->page('about-us/our-story');
        $story = $this->item('Our Story', '/about-us/our-story', ['is_active' => false]);
        $this->assertFalse($this->opens('about-us/our-story'));

        $story->delete();

        $this->assertTrue($this->opens('about-us/our-story'));
    }

    public function test_the_menu_api_is_unchanged(): void
    {
        $about = $this->item('About Pilestone', null);
        $this->item('Our Story', '/about-us/our-story', ['parent_id' => $about->id]);
        $this->item('Our Team', '/about-us/our-teams', ['parent_id' => $about->id, 'is_active' => false]);
        $this->item('Careers', '/career', ['open_in_new_tab' => true]);

        $menu = $this->getJson('/api/v1/layout')->assertOk()->json('menu');

        $this->assertSame(['About Pilestone', 'Careers'], array_column($menu, 'label'));
        $this->assertSame(['Our Story'], array_column($menu[0]['children'], 'label'));
        $this->assertSame(['id', 'label', 'url', 'new_tab', 'children'], array_keys($menu[1]));
        $this->assertTrue($menu[1]['new_tab']);
    }

    public function test_saving_a_menu_item_tells_the_site_to_refresh_its_pages_too(): void
    {
        $this->page('about-us/our-story');
        $story = $this->item('Our Story', '/about-us/our-story');
        $this->frontendListens();

        $story->update(['is_active' => false]);

        $this->assertSiteTold('layout', 'pages');
    }
}
