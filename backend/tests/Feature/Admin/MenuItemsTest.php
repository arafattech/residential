<?php

namespace Tests\Feature\Admin;

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/**
 * The menu. In the old admin it was one page with pop-up forms; here the list has a normal create and edit page.
 * The site menu from the seeder: Home, About Pilestone (5 children), Projects (3), Careers, News & Events,
 * Contact Us, Privacy Policy.
 */
class MenuItemsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdmin();
    }

    private function item(string $label): MenuItem
    {
        return MenuItem::where('label', $label)->firstOrFail();
    }

    private function form(array $override = []): array
    {
        return $override + ['menu' => 'main', 'label' => 'New item', 'url' => '/new', 'is_active' => '1'];
    }

    public function test_content_editors_can_open_the_menu(): void
    {
        $this->signInAs('Content Editor');

        $this->get('/admin/menu-items')->assertOk()->assertSee('New menu item');
    }

    public function test_the_list_shows_every_item_in_order_with_sub_items_indented(): void
    {
        $this->signInAs('Admin');

        $html = $this->get('/admin/menu-items')->assertOk()
            ->assertSeeInOrder(['Home', 'About Pilestone', '— Who We Are', '— Our Team', 'Projects', '— Ongoing', 'Careers'])
            ->assertSee('Reorder')
            ->getContent();
        $this->assertStringContainsString('<span class="cell-text is-bold">About Pilestone</span>', $html);   // top level: bold
        $this->assertStringContainsString('<span class="cell-text">— Who We Are</span>', $html);            // sub item: dash
        $this->assertStringNotContainsString('per-page', $html);                                            // not paged
        $this->assertSame(MenuItem::count(), substr_count($html, '<tr data-id='));
    }

    public function test_the_list_can_be_searched_by_label(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin/menu-items?search=equipment')->assertSee('Our Equipment')->assertDontSee('Who We Are');
    }

    public function test_a_new_top_level_item_goes_to_the_end_of_the_menu(): void
    {
        $this->signInAs('Admin');
        $last = (int) MenuItem::max('sort_order');

        $this->get('/admin/menu-items/create')->assertOk()
            ->assertSee('Leave empty for a top-level item. Parent items usually have no link and just open their sub-menu.')
            ->assertSee('Site path like /projects, or a full https:// address. Empty = no link.')
            ->assertSee('Open in new tab')->assertSee('Show in menu')
            ->assertSee('Off: the link leaves the menu and its page answers “not found”, even when the address is typed.');

        $this->post('/admin/menu-items', ['label' => 'New item', 'url' => '/new', 'open_in_new_tab' => '1', 'is_active' => '1'])->assertRedirect('/admin/menu-items');

        $item = $this->item('New item');
        $this->assertSame('main', $item->menu);
        $this->assertNull($item->parent_id);
        $this->assertSame($last + 1, $item->sort_order);
        $this->assertSame('/new', $item->url);
        $this->assertTrue($item->open_in_new_tab);
        $this->assertTrue($item->is_active);
        $this->get('/admin/menu-items')->assertSee('Menu item created.');
    }

    public function test_the_parent_choice_offers_the_top_level_items_only(): void
    {
        $this->signInAs('Admin');
        $about = $this->item('About Pilestone');
        $story = $this->item('Who We Are');

        $html = $this->get('/admin/menu-items/create')->getContent();
        preg_match('#<select[^>]*name="parent_id".*?</select>#s', $html, $m);
        $this->assertStringContainsString('About Pilestone', $m[0]);
        $this->assertStringContainsString('Privacy Policy', $m[0]);
        $this->assertStringNotContainsString('Who We Are', $m[0]);

        $this->post('/admin/menu-items', $this->form(['label' => 'Sub page', 'parent_id' => (string) $about->id]))->assertRedirect('/admin/menu-items');
        $this->assertSame($about->id, $this->item('Sub page')->parent_id);

        $this->from('/admin/menu-items/create')->post('/admin/menu-items', $this->form(['label' => 'Too deep', 'parent_id' => (string) $story->id]))
            ->assertSessionHasErrors(['parent_id']);
        $this->assertDatabaseMissing('menu_items', ['label' => 'Too deep']);
    }

    public function test_editing_an_item_keeps_the_place_it_has_in_the_menu(): void
    {
        $this->signInAs('Admin');
        $team = $this->item('Our Team');
        $place = $team->sort_order;

        $this->get("/admin/menu-items/{$team->id}/edit")->assertOk()
            ->assertSee('value="Our Team"', false)->assertSee('value="/about-us/our-teams"', false)
            ->assertSee('<option value="'.$team->parent_id.'" selected>', false)
            ->assertDontSee('name="sort_order"', false);
        $this->put("/admin/menu-items/{$team->id}", $this->form(['label' => 'The Team', 'url' => '/about-us/team', 'parent_id' => (string) $team->parent_id, 'sort_order' => 999]))
            ->assertRedirect('/admin/menu-items');

        $team->refresh();
        $this->assertSame('The Team', $team->label);
        $this->assertSame('/about-us/team', $team->url);
        $this->assertSame($place, $team->sort_order);
        $this->get('/admin/menu-items')->assertSee('Menu item saved.');
    }

    public function test_an_item_can_lose_its_link_and_its_parent(): void
    {
        $this->signInAs('Admin');
        $team = $this->item('Our Team');

        $this->put("/admin/menu-items/{$team->id}", $this->form(['label' => 'Our Team', 'url' => '', 'parent_id' => '']))->assertSessionHasNoErrors();

        $team->refresh();
        $this->assertNull($team->url);
        $this->assertNull($team->parent_id);
        $this->assertFalse($team->open_in_new_tab);
    }

    public function test_the_form_is_checked(): void
    {
        $this->signInAs('Admin');
        $count = MenuItem::count();

        $this->from('/admin/menu-items/create')->post('/admin/menu-items', ['label' => '', 'url' => 'x'])->assertSessionHasErrors(['label']);
        $this->post('/admin/menu-items', $this->form(['label' => str_repeat('l', 101)]))->assertSessionHasErrors(['label']);
        $this->post('/admin/menu-items', $this->form(['url' => str_repeat('u', 501)]))->assertSessionHasErrors(['url']);
        $this->post('/admin/menu-items', $this->form(['parent_id' => '99999']))->assertSessionHasErrors(['parent_id']);
        $this->assertSame($count, MenuItem::count());
    }

    public function test_the_switch_in_the_list_hides_an_item_from_the_website(): void
    {
        $this->signInAs('Admin');
        $story = $this->item('Who We Are');
        $this->getJson('/api/v1/layout'); // fills the cache

        $this->postJson("/admin/menu-items/{$story->id}/toggle", ['field' => 'is_active', 'value' => 0])->assertOk();

        $this->assertFalse($story->fresh()->is_active);
        $children = collect($this->getJson('/api/v1/layout')->json('menu.1.children'))->pluck('label')->all();
        $this->assertNotContains('Who We Are', $children);
    }

    public function test_the_switch_in_the_list_also_switches_the_page_of_the_item_off(): void
    {
        $this->signInAs('Admin');
        Page::create(['slug' => 'our-story', 'path' => 'about-us/our-story', 'type' => 'basic', 'title' => 'Who We Are', 'is_published' => true,
            'blocks' => [['id' => 'b1', 'type' => 'banner', 'data' => ['title' => 'Who We Are']]]]);
        $story = $this->item('Who We Are');
        $this->getJson('/api/v1/pages/about-us/our-story')->assertOk();

        $this->postJson("/admin/menu-items/{$story->id}/toggle", ['field' => 'is_active', 'value' => 0])->assertOk();
        $this->getJson('/api/v1/pages/about-us/our-story')->assertNotFound();
        $this->assertNotContains('/about-us/our-story', $this->getJson('/api/v1/seo/paths')->json());

        $this->postJson("/admin/menu-items/{$story->id}/toggle", ['field' => 'is_active', 'value' => 1])->assertOk();
        $this->getJson('/api/v1/pages/about-us/our-story')->assertOk();
        $this->assertContains('/about-us/our-story', $this->getJson('/api/v1/seo/paths')->json());
    }

    public function test_dragging_rows_reorders_the_website_menu(): void
    {
        $this->signInAs('Admin');
        $this->getJson('/api/v1/layout'); // fills the cache
        $about = $this->item('About Pilestone');
        $team = $this->item('Our Team');
        $why = $this->item('Our Equipment');

        $order = MenuItem::orderBy('sort_order')->pluck('id')->all();
        $a = array_search($team->id, $order);
        $b = array_search($why->id, $order);
        [$order[$a], $order[$b]] = [$order[$b], $order[$a]];

        $this->get('/admin/menu-items?reorder=1')->assertOk()->assertSee('Done reordering');
        $this->postJson('/admin/menu-items/reorder', ['order' => $order])->assertOk();

        $this->assertSame(range(1, count($order)), MenuItem::orderBy('sort_order')->pluck('sort_order')->all());
        $children = collect($this->getJson('/api/v1/layout')->json('menu.1.children'))->pluck('label')->all();
        $this->assertSame('Our Team', $children[2]);
        $this->assertSame('Our Equipment', $children[3]);
        $this->assertSame($about->id, $team->fresh()->parent_id);
    }

    public function test_deleting_a_parent_deletes_its_sub_items(): void
    {
        $this->signInAs('Admin');
        $projects = $this->item('Projects');
        $before = MenuItem::count();

        $this->get('/admin/menu-items')->assertSee('data-confirm', false);   // a delete button on every row
        $this->delete("/admin/menu-items/{$projects->id}")->assertRedirect('/admin/menu-items');

        $this->assertSame($before - 4, MenuItem::count());   // Projects + Ongoing, Upcoming, Completed
        $this->assertDatabaseMissing('menu_items', ['label' => 'Ongoing']);
        $this->get('/admin/menu-items')->assertSee('Menu item deleted.');
    }

    public function test_bulk_delete(): void
    {
        $this->signInAs('Admin');
        $ids = [$this->item('Careers')->id, $this->item('Privacy Policy')->id];

        $this->post('/admin/menu-items/bulk-delete', ['ids' => $ids])->assertRedirect('/admin/menu-items');

        $this->assertSame(0, MenuItem::whereKey($ids)->count());
        $this->get('/admin/menu-items')->assertSee('2 menu items deleted.');
    }

    public function test_the_sales_team_cannot_open_it(): void
    {
        $this->signInAs('Sales Agent');
        $count = MenuItem::count();

        $this->get('/admin/menu-items')->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/menu-items', $this->form())->assertForbidden();
        $this->assertSame($count, MenuItem::count());
    }
}
