<?php

namespace Tests\Feature\Admin;

use App\Admin\Resources\PageResource;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Project;
use App\Support\CmsBlocks;
use App\Support\HomeBlocks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\AdminTesting;
use Tests\Concerns\SubmitsRenderedForms;
use Tests\TestCase;

/** The pages resource: edit any page, make ordinary pages (and delete only those), and what the edit form shows depends on the type of the page. */
class PagesTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;
    use SubmitsRenderedForms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdmin(); // the forms the "form" section can point to
    }

    /** The inside of every <template> of a rendered form (the blank sections the browser adds). @return list<string> */
    private function templatesOf(string $html): array
    {
        preg_match_all('#<template.*?</template>#s', $html, $m);

        return $m[0];
    }

    private function page(array $attributes = []): Page
    {
        static $n = 0;
        $n++;

        return Page::create($attributes + ['slug' => "page-{$n}", 'path' => "page-{$n}", 'type' => 'basic', 'title' => "Page {$n}"]);
    }

    /** One section of every type of the home page, in the shape the form saves. */
    private function homeBlocks(): array
    {
        $h = ['is_hidden' => false];

        return [
            ['id' => 'b-hero', 'type' => 'hero', 'data' => $h + ['title' => 'setting standards', 'slides' => [['image' => ['path' => 'home/one.jpg']], ['image' => ['path' => 'home/two.jpg']]]]],
            ['id' => 'b-intro', 'type' => 'intro', 'data' => $h + ['text' => 'Our real estate portfolio.', 'image' => ['path' => 'home/intro.jpg'], 'marquee' => ['Prime Locations', 'On-time Delivery'], 'video_file' => 'videos/intro.mp4', 'vimeo_id' => '1236949895']],
            ['id' => 'b-featured', 'type' => 'featured_projects', 'data' => $h + ['title' => 'Featured Projects', 'items' => [['project' => 'helix', 'background_image' => ['path' => 'home/bg.jpg'], 'mobile_image' => ['path' => 'home/m.jpg'], 'video_file' => 'videos/h.mp4', 'video_poster' => ['path' => 'home/p.jpg']]]]],
            ['id' => 'b-stats', 'type' => 'stats', 'data' => $h + ['heading' => "Witness, As We\n**Transform Your** Land", 'image' => ['path' => 'home/s.png'], 'items' => [['label' => 'Years', 'value' => 21, 'prefix' => null, 'suffix' => '+'], ['label' => 'Projects', 'value' => 115, 'prefix' => null, 'suffix' => '+']]]],
            ['id' => 'b-map', 'type' => 'projects_map', 'data' => $h + ['title' => 'Projects']],
            ['id' => 'b-explore', 'type' => 'explore', 'data' => $h + ['title' => 'Explore', 'items' => [['title' => 'Dhaka Tower', 'url' => 'https://dhaka-tower.com/', 'image' => null, 'video_file' => 'videos/dt.mp4', 'vimeo_id' => '949577866']]]],
            ['id' => 'b-biz', 'type' => 'businesses', 'data' => $h + ['title' => 'Businesses', 'items' => [['name' => 'Retail', 'image' => ['path' => 'home/r.png'], 'companies' => [['label' => 'Pilestone Lifestyle', 'url' => 'https://example.com/']]]]]],
            ['id' => 'b-connect', 'type' => 'connect', 'data' => $h + ['title' => "Let's Connect", 'image' => ['path' => 'home/c.png'], 'links' => [['title' => 'Clients', 'brief' => 'Discover.', 'url' => '/contact/clients']]]],
        ];
    }

    /** One section of every type of an ordinary page, in the shape the form saves. */
    private function cmsBlocks(): array
    {
        $h = ['is_hidden' => false];

        return [
            ['id' => 'c01', 'type' => 'banner', 'data' => $h + ['title' => 'Our Story', 'image' => ['path' => 'pages/banner.jpg']]],
            ['id' => 'c02', 'type' => 'story', 'data' => $h + ['title' => 'Foundation', 'image' => ['path' => 'pages/story.jpg'], 'text' => '<p>Long text</p>']],
            ['id' => 'c03', 'type' => 'columns', 'data' => $h + ['title' => 'Two columns', 'left' => '<p>Left</p>', 'right' => '<p>Right</p>']],
            ['id' => 'c04', 'type' => 'logo_rationale', 'data' => $h + ['image' => ['path' => 'pages/logo.png'], 'text' => '<h2>Our Logo</h2><p>Because.</p>']],
            ['id' => 'c05', 'type' => 'vision_mission', 'data' => $h + ['items' => [['title' => 'Vision', 'text' => 'To be the best.', 'image' => ['path' => 'pages/v.png']], ['title' => 'Mission', 'text' => 'To build.', 'image' => null]]]],
            ['id' => 'c06', 'type' => 'values', 'data' => $h + ['title' => 'Values', 'image' => ['path' => 'pages/val.jpg'], 'text' => '<p>Under</p>', 'items' => [['title' => 'Integrity', 'text' => 'We are honest.']]]],
            ['id' => 'c07', 'type' => 'intro', 'data' => $h + ['title' => 'Why Pilestone?', 'text' => '<p>Because.</p>']],
            ['id' => 'c08', 'type' => 'cards', 'data' => $h + ['columns' => 3, 'items' => [['title' => 'Quality', 'badge' => null, 'text' => 'Best.', 'image' => ['path' => 'pages/q.png']]]]],
            ['id' => 'c09', 'type' => 'firsts', 'data' => $h + ['title' => 'Firsts', 'slides' => [['name' => 'Pinnacle', 'headline' => 'First', 'place' => 'Gulshan', 'image' => ['path' => 'pages/p1.jpg'], 'left_image' => ['path' => 'pages/p2.jpg'], 'right_image' => null]]]],
            ['id' => 'c10', 'type' => 'tiles', 'data' => $h + ['title' => 'Businesses', 'columns' => 4, 'items' => [['title' => 'Retail', 'text' => null, 'image' => ['path' => 'pages/r.jpg'], 'links' => [['label' => 'Shop', 'url' => 'https://x.test']]]]]],
            ['id' => 'c11', 'type' => 'logos', 'data' => $h + ['title' => 'Clients', 'text' => 'Trusted by.', 'images' => [['path' => 'pages/l1.png'], ['path' => 'pages/l2.png']]]],
            ['id' => 'c12', 'type' => 'statement', 'data' => $h + ['text' => 'We build.', 'cta_label' => 'Current openings', 'cta_url' => '/career']],
            ['id' => 'c13', 'type' => 'contact_hero', 'data' => $h + ['title' => 'Contact', 'image' => ['path' => 'pages/c.jpg'], 'links' => [['title' => 'Landowners', 'brief' => 'Share land.', 'url' => '/contact/landowners']]]],
            ['id' => 'c14', 'type' => 'form', 'data' => $h + ['title' => 'GET IN TOUCH', 'form' => 'contact', 'show_details' => true]],
            ['id' => 'c15', 'type' => 'map', 'data' => $h + ['title' => 'FIND US', 'lat' => 23.8, 'lng' => 90.4]],
            ['id' => 'c16', 'type' => 'testimonials', 'data' => $h + ['items' => [['name' => 'Rahim', 'image' => ['path' => 'pages/t.jpg'], 'quote' => '<p>Great.</p>']]]],
            ['id' => 'c17', 'type' => 'grid_text', 'data' => $h + ['images' => [['path' => 'pages/g1.jpg']], 'text' => '<p>Collage</p>']],
            ['id' => 'c18', 'type' => 'text_image', 'data' => $h + ['text' => '<p>Text</p>', 'image' => ['path' => 'pages/ti.jpg'], 'image_right' => true]],
            ['id' => 'c19', 'type' => 'text_float', 'data' => $h + ['text' => '<p>Float</p>', 'image' => ['path' => 'pages/tf1.jpg'], 'floating_image' => ['path' => 'pages/tf2.jpg']]],
            ['id' => 'c20', 'type' => 'richtext', 'data' => $h + ['text' => '<p>Plain</p>']],
            ['id' => 'c21', 'type' => 'heading', 'data' => $h + ['text' => "Line one\n**Two** stars"]],
            ['id' => 'c22', 'type' => 'team', 'data' => $h + ['title' => 'Board', 'group' => 'board', 'dimmed' => false]],
            ['id' => 'c23', 'type' => 'full_image', 'data' => $h + ['title' => 'Wide', 'image' => ['path' => 'pages/w.jpg']]],
        ];
    }

    private function homePage(?array $blocks = null): Page
    {
        Project::create(['slug' => 'helix', 'name' => 'Helix', 'is_published' => true]);

        return $this->page(['slug' => 'home', 'path' => 'home', 'type' => 'home', 'title' => 'Home', 'blocks' => $blocks ?? $this->homeBlocks()]);
    }

    // ---- list and access ---------------------------------------------------------------------------------------------

    public function test_the_list_shows_the_pages_oldest_first_with_a_new_page_button_and_no_bulk_delete(): void
    {
        $this->signInAs('Content Editor');
        $this->page(['title' => 'Alpha Page', 'slug' => 'alpha', 'path' => 'alpha']);
        $this->page(['title' => 'Beta Page', 'slug' => 'beta', 'path' => 'beta', 'type' => 'news_index', 'seo_title' => 'Beta SEO']);

        $this->get('/admin/pages')->assertOk()
            ->assertSeeInOrder(['Alpha Page', 'Beta Page'])
            ->assertSee('news_index')->assertSee('Beta SEO')
            ->assertSee('New page')
            ->assertDontSee('data-select-all', false); // pages are deleted one at a time (and only the ones made here), so there is nothing to tick

        $this->get('/admin/pages?sort=title&dir=desc')->assertSeeInOrder(['Beta Page', 'Alpha Page']);
        $this->get('/admin/pages?search=beta')->assertSee('Beta Page')->assertDontSee('Alpha Page');
    }

    public function test_the_built_in_pages_can_not_be_deleted(): void
    {
        $this->signInAs('Super Admin');
        $page = $this->page(); // not made in the admin

        $this->delete("/admin/pages/{$page->id}")->assertForbidden();
        $this->post('/admin/pages/bulk-delete', ['ids' => [$page->id]])->assertForbidden();
        $this->assertNotNull(Page::find($page->id));

        $this->get("/admin/pages/{$page->id}/edit")->assertOk()->assertDontSee('Delete page?');
    }

    // ---- making pages in the admin ---------------------------------------------------------------------------------

    /** What the New page form needs to save: a title, a web address, a place in the menu and one section. */
    private function newPage(array $over = []): callable
    {
        return function (array $input) use ($over) {
            $section = ['type' => 'richtext', 'data' => ['is_hidden' => '0', 'text' => '<p>We respect your privacy.</p>']];

            return array_replace($input, ['title' => 'Privacy Policy', 'slug' => 'privacy-policy', 'menu_place' => 'none', 'blocks' => ['n1' => $section]], $over);
        };
    }

    public function test_the_new_page_form_explains_itself_and_offers_the_groups_that_exist(): void
    {
        $this->signInAs('Content Editor');
        $this->page(['title' => 'Our Story', 'slug' => 'our-story', 'path' => 'about-us/our-story']);

        $this->get('/admin/pages/create')->assertOk()
            ->assertSee('Address starts with')->assertSee('Nothing, just /your-page')->assertSee('About Us (/about-us/your-page)')
            ->assertSee('Show in menu')->assertSee('Not in the menu')->assertSee('Main menu (top level)')
            ->assertSee('Address on the website')->assertSee('Web address')
            ->assertSee('Page sections (in page order)')
            ->assertDontSee('Header title'); // the options of the other page types stay out of it
    }

    public function test_a_page_made_in_the_admin_gets_its_address_type_and_mark(): void
    {
        $this->signInAs('Content Editor');

        $this->submitCreateForm('pages', $this->newPage())->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $page = Page::where('slug', 'privacy-policy')->firstOrFail();
        $this->assertSame('privacy-policy', $page->path);
        $this->assertSame('basic', $page->type);
        $this->assertTrue($page->is_published);
        $this->assertNotNull($page->published_at);
        $this->assertTrue($page->data['custom']);
        $this->assertSame(['richtext'], array_column($page->blocks, 'type'));
        $this->assertTrue(PageResource::isCustom($page));
        $this->get('/admin/pages')->assertSee('Privacy Policy')->assertSee('Visible');

        // the website can read it at once
        $this->getJson('/api/v1/pages/privacy-policy')->assertOk()->assertJsonPath('title', 'Privacy Policy')->assertJsonPath('blocks.0.type', 'richtext');
        $this->assertContains('/privacy-policy', $this->getJson('/api/v1/seo/paths')->json());
    }

    public function test_a_page_can_go_in_a_group_and_the_address_shows_it(): void
    {
        $this->signInAs('Content Editor');
        $this->page(['title' => 'Our Story', 'slug' => 'our-story', 'path' => 'about-us/our-story']);

        $this->submitCreateForm('pages', $this->newPage(['parent_path' => 'about-us', 'title' => 'EHS', 'slug' => 'ehs']))
            ->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $this->assertSame('about-us/ehs', Page::where('slug', 'ehs')->value('path'));
        $this->getJson('/api/v1/pages/about-us/ehs')->assertOk()->assertJsonPath('path', 'about-us/ehs')->assertJsonPath('title', 'EHS');
    }

    public function test_a_group_that_is_not_offered_is_refused(): void
    {
        $this->signInAs('Content Editor');

        $this->submitCreateForm('pages', $this->newPage(['parent_path' => '../etc']))->assertSessionHasErrors('parent_path');
        $this->assertSame(0, Page::count());
    }

    public function test_the_live_line_shows_the_address_while_typing(): void
    {
        $this->signInAs('Content Editor');
        $this->page(['title' => 'Our Story', 'slug' => 'our-story', 'path' => 'about-us/our-story']);
        config(['services.frontend.url' => 'https://site.test']);

        $this->postJson('/admin/pages/live/address', ['state' => ['slug' => 'ehs', 'parent_path' => 'about-us']])
            ->assertOk()->assertJsonPath('html', 'https://site.test/about-us/ehs');
        $this->postJson('/admin/pages/live/address', ['state' => ['slug' => '', 'parent_path' => 'top']])
            ->assertOk()->assertJsonPath('html', 'https://site.test/your-page');
    }

    public function test_the_web_address_is_checked(): void
    {
        $this->signInAs('Content Editor');
        $this->page(['title' => 'Taken', 'slug' => 'taken', 'path' => 'taken']);
        $this->page(['title' => 'Other', 'slug' => 'other', 'path' => 'legal/other']);

        // not an address of the website itself
        foreach (['projects', 'career', 'news-events', 'api', 'brochure', 'about-us', 'contact'] as $reserved) {
            $this->submitCreateForm('pages', $this->newPage(['slug' => $reserved]))->assertSessionHasErrors('slug');
        }
        // letters, numbers and single dashes only
        foreach (['Privacy Policy', 'privacy_policy', 'Privacy-Policy', 'a/b', '-x', 'x--y', 'x-'] as $bad) {
            $this->submitCreateForm('pages', $this->newPage(['slug' => $bad]))->assertSessionHasErrors('slug');
        }
        // not taken (the same slug may not be used twice, and a whole address may not either)
        $this->submitCreateForm('pages', $this->newPage(['slug' => 'taken']))->assertSessionHasErrors('slug');
        $this->submitCreateForm('pages', $this->newPage(['slug' => 'other']))->assertSessionHasErrors('slug');

        $this->assertSame(2, Page::count());
    }

    public function test_a_page_needs_a_title_and_at_least_one_section(): void
    {
        $this->signInAs('Content Editor');

        $this->submitCreateForm('pages', $this->newPage(['title' => '']))->assertSessionHasErrors('title');
        $this->submitCreateForm('pages', fn (array $input) => ['title' => 'Terms', 'slug' => 'terms', 'menu_place' => 'none'] + $input)
            ->assertSessionHasErrors('blocks');
        $this->assertSame(0, Page::count());
    }

    public function test_only_people_who_may_create_pages_can(): void
    {
        foreach (['Sales Manager', 'Sales Agent'] as $role) {
            $this->signInAs($role);
            $this->get('/admin/pages/create')->assertRedirect(route('admin.dashboard'));
            $this->post('/admin/pages', ['title' => 'New', 'slug' => 'new', 'is_published' => '1'])->assertForbidden();
        }
        $this->assertSame(0, Page::count());

        foreach (['Super Admin', 'Admin', 'Content Editor'] as $role) {
            $this->signInAs($role);
            $this->get('/admin/pages/create')->assertOk();
        }
    }

    public function test_a_page_made_in_the_admin_can_be_deleted_but_only_that_kind(): void
    {
        $this->signInAs('Content Editor');
        $this->submitCreateForm('pages', $this->newPage())->assertRedirect('/admin/pages');
        $mine = Page::where('slug', 'privacy-policy')->firstOrFail();
        $builtIn = $this->page();

        $this->get("/admin/pages/{$mine->id}/edit")->assertOk()->assertSee('Delete page?');
        $this->get("/admin/pages/{$builtIn->id}/edit")->assertOk()->assertDontSee('Delete page?');

        $this->delete("/admin/pages/{$builtIn->id}")->assertForbidden();
        $this->post('/admin/pages/bulk-delete', ['ids' => [$mine->id]])->assertForbidden(); // one at a time
        $this->delete("/admin/pages/{$mine->id}")->assertRedirect('/admin/pages');

        $this->assertNull(Page::find($mine->id));
        $this->assertNotNull(Page::find($builtIn->id));
        $this->getJson('/api/v1/pages/privacy-policy')->assertNotFound();
    }

    // ---- the page and the menu --------------------------------------------------------------------------------------

    /** The site starts with the default menu (it already has a Privacy Policy item); these tests build their own. */
    private function signInWithAnEmptyMenu(): void
    {
        $this->signInAs('Content Editor');
        MenuItem::query()->delete();
    }

    private function menuItem(array $over = []): MenuItem
    {
        return MenuItem::create($over + ['menu' => 'main', 'label' => 'Item', 'url' => null, 'is_active' => true, 'open_in_new_tab' => false, 'sort_order' => (int) MenuItem::max('sort_order') + 1]);
    }

    public function test_the_menu_place_must_be_chosen(): void
    {
        $this->signInWithAnEmptyMenu();

        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'choose']))->assertSessionHasErrors('menu_place');
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'nonsense']))->assertSessionHasErrors('menu_place');
        $this->assertSame(0, Page::count());
        $this->assertSame(0, MenuItem::count());
    }

    public function test_not_in_the_menu_makes_no_menu_item(): void
    {
        $this->signInWithAnEmptyMenu();

        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'none']))->assertRedirect('/admin/pages');

        $this->assertSame(0, MenuItem::count());
        $this->get('/admin/pages/'.Page::value('id').'/edit')->assertSee('Not in the menu yet');
    }

    public function test_a_page_can_be_put_at_the_top_of_the_menu_with_the_title_or_its_own_label(): void
    {
        $this->signInWithAnEmptyMenu();
        $this->menuItem(['label' => 'Home', 'url' => '/', 'sort_order' => 4]);

        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'top']))->assertRedirect('/admin/pages')->assertSessionHasNoErrors();
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'top', 'menu_label' => 'Terms', 'title' => 'Terms and Conditions', 'slug' => 'terms']))->assertRedirect('/admin/pages');

        $privacy = MenuItem::where('url', '/privacy-policy')->firstOrFail();
        $this->assertSame('Privacy Policy', $privacy->label);
        $this->assertNull($privacy->parent_id);
        $this->assertTrue($privacy->is_active);
        $this->assertSame(5, $privacy->sort_order); // at the end
        $this->assertSame('Terms', MenuItem::where('url', '/terms')->value('label'));
        $this->assertSame(['/', '/privacy-policy', '/terms'], array_column(MenuItem::tree(), 'url'));
        $this->getJson('/api/v1/pages/privacy-policy')->assertOk(); // an item that is on does not hide its page
        $this->get('/admin/pages/'.Page::where('slug', 'privacy-policy')->value('id').'/edit')->assertSee('Yes: “Privacy Policy”');
    }

    public function test_a_page_can_go_under_a_menu_item(): void
    {
        $this->signInWithAnEmptyMenu();
        $parent = $this->menuItem(['label' => 'Office Arafat']);

        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'under:'.$parent->id]))->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $child = MenuItem::where('url', '/privacy-policy')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame('Privacy Policy', $child->label);
        $this->get('/admin/pages/'.Page::value('id').'/edit')->assertSee('under “Office Arafat”');
    }

    public function test_only_top_level_items_are_offered_to_put_a_page_under(): void
    {
        $this->signInWithAnEmptyMenu();
        $parent = $this->menuItem(['label' => 'Office Arafat']);
        $child = $this->menuItem(['label' => 'Chat GPT', 'url' => '/arafat/sagor', 'parent_id' => $parent->id]);
        $off = $this->menuItem(['label' => 'Hidden Menu', 'is_active' => false]);

        $this->get('/admin/pages/create')->assertOk()->assertSee('Under “Office Arafat” (sub-menu)')->assertDontSee('Under “Chat GPT”')->assertDontSee('Under “Hidden Menu”');

        // a sub-menu item can not be a parent, and a switched-off item is not offered
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'under:'.$child->id]))->assertSessionHasErrors('menu_place');
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'under:'.$off->id]))->assertSessionHasErrors('menu_place');
        $this->assertSame(3, MenuItem::count());
    }

    public function test_a_menu_item_without_a_page_is_offered_and_gets_the_link_of_the_new_page(): void
    {
        $this->signInWithAnEmptyMenu();
        $empty = $this->menuItem(['label' => 'Office Arafat']);
        $broken = $this->menuItem(['label' => 'Chat GPT', 'url' => 'arafat/sagor', 'parent_id' => $empty->id]);
        $nowhere = $this->menuItem(['label' => 'Lost', 'url' => '/arafat/sagor']);
        $fine = $this->menuItem(['label' => 'Projects', 'url' => '/projects']);
        $external = $this->menuItem(['label' => 'Maps', 'url' => 'https://maps.example.com']);
        $this->page(['title' => 'Our Story', 'slug' => 'our-story', 'path' => 'about-us/our-story']);
        $this->menuItem(['label' => 'Story', 'url' => '/about-us/our-story']);

        $this->get('/admin/pages/create')->assertOk()
            ->assertSee('Use the menu item “Office Arafat” (it has no link yet)')
            ->assertSee('Use the menu item “Chat GPT” (its link arafat/sagor goes nowhere)')
            ->assertSee('Use the menu item “Lost” (its link /arafat/sagor goes nowhere)')
            ->assertDontSee('Use the menu item “Projects”') // the website answers /projects itself
            ->assertDontSee('Use the menu item “Maps”')
            ->assertDontSee('Use the menu item “Story”'); // it has a page

        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'use:'.$broken->id]))->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $this->assertSame('/privacy-policy', $broken->fresh()->url);
        $this->assertSame('Chat GPT', $broken->fresh()->label); // the name they chose stays
        $this->assertSame($empty->id, $broken->fresh()->parent_id);
        $this->assertSame(6, MenuItem::count()); // no extra item
        $this->assertSame('/projects', $fine->fresh()->url);
        $this->assertSame('https://maps.example.com', $external->fresh()->url);
        $this->assertSame('/arafat/sagor', $nowhere->fresh()->url);
    }

    public function test_the_menu_picker_has_a_search_box_main_items_in_bold_and_sub_items_normal_in_menu_order(): void
    {
        $this->signInWithAnEmptyMenu();
        $home = $this->menuItem(['label' => 'Home', 'url' => '/']);
        $office = $this->menuItem(['label' => 'Office Arafat']);
        $chat = $this->menuItem(['label' => 'Chat GPT', 'url' => 'arafat/sagor', 'parent_id' => $office->id]);
        $this->menuItem(['label' => 'Terms', 'url' => '/terms', 'parent_id' => $home->id]); // has no page, so it waits for one too

        $html = $this->get('/admin/pages/create')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<select[^>]*name="menu_place"[^>]*data-combo/', $html);
        $this->assertMatchesRegularExpression('/<option value="choose"[^>]*data-tier="hidden"/', $html); // the "Choose..." start is not a row
        $this->assertMatchesRegularExpression('/<option value="top"[^>]*data-tier="main"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="none"[^>]*data-tier/', $html);
        $this->assertMatchesRegularExpression('/<option value="under:'.$office->id.'"[^>]*data-tier="main"\s*>Under “Office Arafat”/u', $html);
        $this->assertMatchesRegularExpression('/<option value="use:'.$office->id.'"[^>]*data-tier="main"\s*>Use the menu item “Office Arafat”/u', $html);
        $this->assertMatchesRegularExpression('/<option value="use:'.$chat->id.'"[^>]*data-tier="sub"\s*>Use the menu item “Chat GPT”/u', $html);

        // one block per top-level item, in menu order: its "under", its "use", then its sub-menu items
        $at = fn (string $value) => strpos($html, 'value="'.$value.'"');
        $this->assertLessThan($at('under:'.$office->id), $at('under:'.$home->id));
        $this->assertLessThan($at('use:'.$office->id), $at('under:'.$office->id));
        $this->assertLessThan($at('use:'.$chat->id), $at('use:'.$office->id));
        $this->assertLessThan($at('under:'.$home->id), $at('top'));
        $this->assertGreaterThan($at('under:'.$home->id), $at('use:'.MenuItem::where('label', 'Terms')->value('id'))); // a sub item stays with its own parent
        $this->assertLessThan($at('under:'.$office->id), $at('use:'.MenuItem::where('label', 'Terms')->value('id')));
    }

    public function test_an_item_of_another_menu_or_one_that_is_not_offered_can_not_be_used(): void
    {
        $this->signInWithAnEmptyMenu();
        $other = $this->menuItem(['label' => 'Footer thing', 'menu' => 'footer']);
        $fine = $this->menuItem(['label' => 'Projects', 'url' => '/projects']);

        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'use:'.$other->id]))->assertSessionHasErrors('menu_place');
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'use:'.$fine->id]))->assertSessionHasErrors('menu_place');
        $this->assertSame(0, Page::count());
        $this->assertNull($other->fresh()->url);
        $this->assertSame('/projects', $fine->fresh()->url);
    }

    public function test_a_second_menu_item_for_an_address_the_menu_already_links_to_is_refused(): void
    {
        $this->signInWithAnEmptyMenu();
        $this->menuItem(['label' => 'Legal', 'url' => '/Privacy-Policy']);

        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'top']))
            ->assertSessionHasErrors(['menu_place' => 'The menu already has an item for /privacy-policy: “Legal”. Choose “Use the menu item ...” for it, or “Not in the menu”.']);
        $this->assertSame(0, Page::count());

        // the page itself is fine: that item shows it
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'none']))->assertRedirect('/admin/pages');
        $this->assertSame(1, MenuItem::count());
        $this->getJson('/api/v1/pages/privacy-policy')->assertOk();
    }

    public function test_the_menu_item_is_not_made_when_the_page_is_refused(): void
    {
        $this->signInWithAnEmptyMenu();
        $this->page(['title' => 'Taken', 'slug' => 'taken', 'path' => 'taken']);

        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'top', 'slug' => 'taken']))->assertSessionHasErrors('slug');
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'top', 'blocks' => []]))->assertSessionHasErrors('blocks');

        $this->assertSame(0, MenuItem::count());
    }

    public function test_deleting_a_page_made_here_takes_its_menu_item_with_it_and_keeps_a_sub_menu(): void
    {
        $this->signInWithAnEmptyMenu();
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'top']))->assertRedirect('/admin/pages');
        $this->submitCreateForm('pages', $this->newPage(['menu_place' => 'top', 'title' => 'Terms', 'slug' => 'terms']))->assertRedirect('/admin/pages');
        $terms = MenuItem::where('url', '/terms')->firstOrFail();
        $sub = $this->menuItem(['label' => 'Cookies', 'url' => '/cookies', 'parent_id' => $terms->id]);
        $untouched = $this->menuItem(['label' => 'Projects', 'url' => '/projects']);

        $this->delete('/admin/pages/'.Page::where('slug', 'privacy-policy')->value('id'))->assertRedirect('/admin/pages');
        $this->assertNull(MenuItem::where('url', '/privacy-policy')->first()); // nothing left that leads nowhere

        $this->delete('/admin/pages/'.Page::where('slug', 'terms')->value('id'))->assertRedirect('/admin/pages');
        $this->assertNull($terms->fresh()->url); // it has a sub-menu: stays as a heading
        $this->assertNotNull($sub->fresh());
        $this->assertSame('/projects', $untouched->fresh()->url);
    }

    public function test_a_page_without_a_menu_item_says_so_on_its_edit_form(): void
    {
        $this->signInWithAnEmptyMenu();
        $this->submitCreateForm('pages', $this->newPage())->assertRedirect('/admin/pages');
        $page = Page::firstOrFail();
        $this->get("/admin/pages/{$page->id}/edit")->assertOk()->assertSee('Not in the menu yet. Add an item in Menu with the link /privacy-policy.');

        $this->menuItem(['label' => 'Legal', 'url' => '/Privacy-Policy', 'is_active' => false]);
        $this->get("/admin/pages/{$page->id}/edit")->assertOk()->assertSee('Yes: “Legal” (switched off)');
    }

    public function test_built_in_pages_do_not_show_the_menu_line(): void
    {
        $this->signInWithAnEmptyMenu();
        $page = $this->page();

        $this->get("/admin/pages/{$page->id}/edit")->assertOk()->assertDontSee('In the menu')->assertDontSee('Show in menu');
    }

    public function test_a_page_with_every_section_switched_off_is_refused_and_flagged_in_the_list(): void
    {
        $this->signInWithAnEmptyMenu();
        $hidden = fn (string $off) => ['n1' => ['type' => 'richtext', 'data' => ['is_hidden' => $off, 'text' => '<p>Hello</p>']]];

        // it would answer "not found" (the website leaves hidden sections out), so the form says so instead of saving it
        $this->submitCreateForm('pages', $this->newPage(['blocks' => $hidden('1')]))->assertSessionHasErrors('blocks');
        $this->assertSame(0, Page::count());

        $this->submitCreateForm('pages', $this->newPage(['blocks' => $hidden('0')]))->assertRedirect('/admin/pages');
        $page = Page::firstOrFail();
        $this->submitEditForm('pages', $page->id, fn (array $input) => ['blocks' => $hidden('1')] + $input)->assertSessionHasErrors('blocks');
        $this->assertNotTrue($page->fresh()->blocks[array_key_first($page->fresh()->blocks)]['data']['is_hidden'] ?? false);
        $this->get('/admin/pages')->assertSee('Visible');

        // a page that got into that state some other way is marked in the list, not shown as "Visible"
        $page->update(['blocks' => [['id' => 'a', 'type' => 'richtext', 'data' => ['is_hidden' => true, 'text' => 'x']]]]);
        $this->assertFalse($page->fresh()->hasVisibleSection());
        $html = $this->get('/admin/pages')->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('#badge-warning"[^>]*>No section<#', $html));
        $this->getJson('/api/v1/pages/privacy-policy')->assertOk()->assertJsonCount(0, 'blocks');
    }

    public function test_a_page_without_the_delete_permission_can_not_delete_its_own_pages(): void
    {
        $this->signInAs('Super Admin');
        $this->submitCreateForm('pages', $this->newPage())->assertRedirect('/admin/pages');
        $mine = Page::where('slug', 'privacy-policy')->firstOrFail();

        $editor = $this->signInAs('Content Editor');
        $editor->roles->first()->revokePermissionTo('pages.delete');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->get("/admin/pages/{$mine->id}/edit")->assertOk()->assertDontSee('Delete page?');
        $this->delete("/admin/pages/{$mine->id}")->assertForbidden();
        $this->assertNotNull(Page::find($mine->id));
    }

    public function test_changing_the_web_address_of_a_page_made_here_moves_it_and_keeps_its_group(): void
    {
        $this->signInAs('Content Editor');
        $this->page(['title' => 'Our Story', 'slug' => 'our-story', 'path' => 'about-us/our-story']);
        $this->submitCreateForm('pages', $this->newPage(['parent_path' => 'about-us', 'slug' => 'ehs', 'title' => 'EHS']))->assertRedirect('/admin/pages');
        $page = Page::where('slug', 'ehs')->firstOrFail();

        $this->submitEditForm('pages', $page->id, fn (array $input) => ['slug' => 'health-safety'] + $input)->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $this->assertSame('about-us/health-safety', $page->fresh()->path);
        $this->getJson('/api/v1/pages/about-us/health-safety')->assertOk();
        $this->getJson('/api/v1/pages/about-us/ehs')->assertNotFound();
        $this->assertTrue($page->fresh()->data['custom']); // still its own page after an edit
    }

    public function test_a_page_made_here_keeps_its_sections_form_and_still_needs_one_on_edit(): void
    {
        $this->signInAs('Content Editor');
        $this->submitCreateForm('pages', $this->newPage())->assertRedirect('/admin/pages');
        $page = Page::where('slug', 'privacy-policy')->firstOrFail();

        $this->get("/admin/pages/{$page->id}/edit")->assertOk()->assertSee('Page sections (in page order)')->assertSee('Web address');
        $this->submitEditForm('pages', $page->id, function (array $input) {
            unset($input['blocks']);

            return $input;
        })->assertSessionHasErrors('blocks');
        $this->assertCount(1, $page->fresh()->blocks);
    }

    public function test_a_built_in_page_keeps_its_address_when_its_slug_is_edited(): void
    {
        $this->signInAs('Content Editor');
        $page = $this->page(['title' => 'Our Story', 'slug' => 'our-story', 'path' => 'about-us/our-story', 'blocks' => $this->cmsBlocks()]);

        $this->submitEditForm('pages', $page->id, fn (array $input) => ['slug' => 'our-story-2'] + $input)->assertRedirect('/admin/pages');

        $this->assertSame('about-us/our-story', $page->fresh()->path); // links to built-in pages keep working, as before
    }

    public function test_only_the_content_team_may_open_pages(): void
    {
        $page = $this->page();
        foreach (['Super Admin', 'Admin', 'Content Editor'] as $role) {
            $this->signInAs($role);
            $this->get('/admin/pages')->assertOk();
            $this->get("/admin/pages/{$page->id}/edit")->assertOk();
        }

        foreach (['Sales Manager', 'Sales Agent'] as $role) {
            $this->signInAs($role);
            $this->get('/admin/pages')->assertRedirect(route('admin.dashboard'));
            $this->get("/admin/pages/{$page->id}/edit")->assertRedirect(route('admin.dashboard'));
            $this->put("/admin/pages/{$page->id}", ['title' => 'Hacked', 'slug' => 'hacked'])->assertForbidden();
        }
        $this->assertSame($page->title, $page->fresh()->title);
    }

    public function test_the_published_switch_in_the_list_saves_at_once(): void
    {
        $this->signInAs('Content Editor');
        $page = $this->page();

        $this->postJson("/admin/pages/{$page->id}/toggle", ['field' => 'is_published', 'value' => 0])->assertOk()->assertJsonPath('ok', true);
        $this->assertFalse($page->fresh()->is_published);

        $this->postJson("/admin/pages/{$page->id}/toggle", ['field' => 'title', 'value' => 0])->assertForbidden(); // only switches
    }

    public function test_the_list_says_which_pages_are_on_the_website(): void
    {
        $this->signInAs('Content Editor');
        $this->page(['title' => 'Why Pilestone', 'slug' => 'why-pilestone', 'path' => 'about-us/why-pilestone', 'is_published' => true]); // its menu item is on
        $this->page(['title' => 'Our Team', 'slug' => 'our-teams', 'path' => 'about-us/our-teams', 'is_published' => true]);
        $this->page(['title' => 'Old Draft', 'slug' => 'old-draft', 'path' => 'old-draft', 'is_published' => false]);
        MenuItem::where('url', '/about-us/our-teams')->update(['is_active' => false]);

        $menuQueries = 0;
        DB::listen(function ($query) use (&$menuQueries) {
            $menuQueries += str_contains($query->sql, 'menu_items') ? 1 : 0;
        });
        $html = $this->get('/admin/pages')->assertOk()->assertSee('On website')->getContent();

        $this->assertLessThanOrEqual(2, $menuQueries); // the menu is read once for the whole list, not once per row
        $this->assertSame(1, preg_match_all('#badge-success"[^>]*>Visible<#', $html));
        $this->assertSame(1, preg_match_all('#badge-warning"[^>]*>Menu off<#', $html));
        $this->assertSame(1, preg_match_all('#badge-gray"[^>]*>Hidden<#', $html));
        $this->assertStringContainsString('Its menu item is switched off, so the address answers', $html);
    }

    public function test_the_form_explains_what_the_published_switch_does(): void
    {
        $this->signInAs('Content Editor');
        $page = $this->page();

        $this->get("/admin/pages/{$page->id}/edit")->assertOk()
            ->assertSee('Off: the address answers “not found”. It does too while the page&#039;s item in Menu is switched off.', false);
    }

    // ---- what the edit form shows ----------------------------------------------------------------------------------

    public function test_the_edit_form_follows_the_type_of_the_page(): void
    {
        $this->signInAs('Admin');

        $home = $this->homePage();
        $this->get("/admin/pages/{$home->id}/edit")->assertOk()
            ->assertSee('Home page sections (in page order)')->assertDontSee('Page sections (in page order)');

        $about = $this->page(['blocks' => $this->cmsBlocks()]);
        $this->get("/admin/pages/{$about->id}/edit")->assertOk()
            ->assertSee('Page sections (in page order)')->assertDontSee('Home page sections (in page order)');

        foreach (['team_index', 'jobs_index'] as $type) {
            $this->get('/admin/pages/'.$this->page(['type' => $type, 'blocks' => [['id' => 'x', 'type' => 'banner', 'data' => ['title' => 'T']]]])->id.'/edit')
                ->assertOk()->assertSee('Page sections (in page order)');
        }

        $projects = $this->page(['type' => 'projects_index', 'data' => ['header_title' => 'Exclusive']]);
        $this->get("/admin/pages/{$projects->id}/edit")->assertOk()
            ->assertSee('Header image')->assertSee('name="data[header_title]"', false)->assertSee('Exclusive')
            ->assertDontSee('Line on the right of the heading')->assertDontSee('sections (in page order)');

        $news = $this->page(['type' => 'news_index', 'data' => ['subtitle' => 'Stay updated']]);
        $this->get("/admin/pages/{$news->id}/edit")->assertOk()
            ->assertSee('Line on the right of the heading')->assertSee('For example Stay updated with us.')
            ->assertDontSee('Header image');

        $blog = $this->page(['type' => 'blog_index', 'data' => ['subtitle' => 'x']]);
        $this->get("/admin/pages/{$blog->id}/edit")->assertOk()
            ->assertDontSee('Line on the right of the heading')->assertDontSee('Header image')->assertDontSee('sections (in page order)');

        // an ordinary page without sections, or with sections still in the imported shape, has no Content part
        foreach ([[], [['type' => 'basicpage_banner', 'value' => ['title' => 'Imported']]]] as $blocks) {
            $plain = $this->page(['blocks' => $blocks]);
            $this->get("/admin/pages/{$plain->id}/edit")->assertOk()->assertDontSee('sections (in page order)')->assertDontSee('<h3>Content</h3>', false);
        }

        $this->get("/admin/pages/{$home->id}/edit")->assertSee('Changing it later breaks existing links');
    }

    public function test_the_home_form_lists_every_section_and_each_can_be_added_only_once(): void
    {
        $this->signInAs('Admin');
        $home = $this->homePage();

        $html = $this->get("/admin/pages/{$home->id}/edit")->assertOk()->getContent();

        // the sections that exist start folded (the field says collapsed()); the blank form of a new section starts open
        $this->assertSame(8, substr_count(preg_replace('#<template.*?</template>#s', '', $html), 'class="item block is-collapsed" data-item data-block-type='));
        $this->assertStringNotContainsString('is-collapsed', implode('', $this->templatesOf($html)));
        $this->assertStringNotContainsString('class="item is-collapsed"', $html); // the rows inside a folded section are not folded with it
        foreach (HomeBlocks::TYPES as $type) {
            $this->assertMatchesRegularExpression('/data-add-block="'.$type.'"\s+data-block-max="1"/', $html, "{$type} has no limit of one");
        }
        $this->assertStringContainsString('name="blocks[i0][data][is_hidden]"', $html);
        $this->assertStringContainsString('MP4, up to 50 MB.', $html); // the old help text of the video fields
    }

    public function test_every_cms_section_type_has_its_form(): void
    {
        $this->signInAs('Admin');
        $about = $this->page(['blocks' => $this->cmsBlocks()]);

        $html = $this->get("/admin/pages/{$about->id}/edit")->assertOk()->getContent();

        $types = array_column($this->cmsBlocks(), 'type');
        $this->assertCount(23, $types);
        foreach ($types as $type) {
            $this->assertStringContainsString('<template data-template data-type="'.$type.'">', $html, "no blank form for {$type}");
            $this->assertStringContainsString('data-add-block="'.$type.'"', $html);
        }
        $this->assertStringNotContainsString('data-block-max', $html); // only the home page limits its sections
        $this->assertSame(23, substr_count(preg_replace('#<template.*?</template>#s', '', $html), 'class="item block is-collapsed" data-item data-block-type='));
    }

    // ---- saving ------------------------------------------------------------------------------------------------------

    public function test_saving_an_untouched_home_page_keeps_every_section_as_it_was(): void
    {
        $this->signInAs('Content Editor');
        $blocks = $this->homeBlocks();
        $home = $this->homePage($blocks);

        $this->submitEditForm('pages', $home->id)->assertRedirect('/admin/pages')->assertSessionHasNoErrors();
        $this->assertEquals($blocks, $home->fresh()->blocks);

        $saved = $home->fresh()->blocks;
        $this->submitEditForm('pages', $home->id)->assertRedirect('/admin/pages');
        $this->assertSame($saved, $home->fresh()->blocks); // and saving again changes nothing at all
    }

    public function test_saving_an_untouched_ordinary_page_keeps_all_23_section_types_as_they_were(): void
    {
        $this->signInAs('Content Editor');
        $blocks = $this->cmsBlocks();
        $page = $this->page(['blocks' => $blocks, 'seo_title' => 'SEO title', 'seo_description' => 'About it', 'og_image' => ['path' => 'seo/og.png']]);

        $this->submitEditForm('pages', $page->id)->assertRedirect('/admin/pages')->assertSessionHasNoErrors();
        $page->refresh();
        $this->assertEquals($blocks, $page->blocks);
        $this->assertSame('SEO title', $page->seo_title);
        $this->assertSame(['path' => 'seo/og.png'], $page->og_image);
        $this->assertSame('basic', $page->type);

        $saved = $page->blocks;
        $this->submitEditForm('pages', $page->id)->assertRedirect('/admin/pages');
        $this->assertSame($saved, $page->fresh()->blocks);
    }

    public function test_imported_sections_are_edited_and_saved_like_the_old_admin_did(): void
    {
        $this->signInAs('Super Admin');
        Project::create(['slug' => 'helix', 'name' => 'Helix', 'is_published' => true]);

        $blocks = HomeBlocks::canonicalize([
            ['type' => 'statistics', 'value' => ['title' => '<p>Hi <b>there</b></p>', 'stats' => [['title' => 'Years', 'value' => 21, 'prefix' => '', 'suffix' => '+']], 'image' => null]],
            ['type' => 'connect', 'value' => ['title' => 'Connect', 'page_links' => [['title' => 'Clients', 'brief' => 'b', 'detail_url' => '/contact/clients/']]]],
        ]);
        $home = $this->page(['slug' => 'home', 'path' => 'home', 'type' => 'home', 'title' => 'Home', 'blocks' => $blocks]);

        $this->submitEditForm('pages', $home->id)->assertRedirect('/admin/pages')->assertSessionHasNoErrors();
        $home->refresh();
        $this->assertTrue(array_is_list($home->blocks));
        $this->assertSame(['stats', 'connect'], array_column($home->blocks, 'type'));
        $this->assertSame('Hi **there**', $home->blocks[0]['data']['heading']);
        $this->assertSame(21, (int) $home->blocks[0]['data']['items'][0]['value']);
        $this->assertSame('/contact/clients', $home->blocks[1]['data']['links'][0]['url']);
        $this->getJson('/api/v1/home')->assertOk()->assertJsonPath('blocks.0.type', 'stats');

        $about = CmsBlocks::canonicalize([
            ['type' => 'basicpage_banner', 'value' => ['title' => 'Our   Story', 'image' => null]],
            ['type' => 'richtext_block', 'value' => ['text' => '<p data-block-key="x">Hello <script>alert(1)</script><b>world</b></p>']],
            ['type' => 'business_list', 'value' => ['items' => [['title' => 'Retail', 'description' => '', 'image' => null, 'cta' => [['label' => 'Shop', 'link' => ['link' => 'https://x.test']]]]], 'settings' => ['column' => '4']]],
        ]);
        $this->page(['slug' => 'about-us', 'path' => 'about-us', 'type' => 'basic', 'title' => 'About Pilestone']);
        $ourStory = $this->page(['slug' => 'our-story', 'path' => 'about-us/our-story', 'type' => 'basic', 'title' => 'Our Story', 'blocks' => $about]);

        $this->submitEditForm('pages', $ourStory->id)->assertRedirect('/admin/pages')->assertSessionHasNoErrors();
        $ourStory->refresh();
        $this->assertSame(['banner', 'richtext', 'tiles'], array_column($ourStory->blocks, 'type'));
        $this->assertSame('Our Story', $ourStory->blocks[0]['data']['title']);
        $this->assertStringNotContainsString('script', $ourStory->blocks[1]['data']['text']);
        $this->assertStringNotContainsString('data-block-key', $ourStory->blocks[1]['data']['text']);

        $json = $this->getJson('/api/v1/pages/about-us/our-story')->assertOk()->json();
        $this->assertSame('Our Story | About Pilestone', $json['seo']['title']);
        $this->assertSame('Shop', $json['blocks'][2]['data']['items'][0]['links'][0]['label']);
    }

    public function test_editing_a_section_page_changes_only_what_was_edited(): void
    {
        $this->signInAs('Content Editor');
        $page = $this->page(['blocks' => $this->cmsBlocks()]);

        $this->submitEditForm('pages', $page->id, function (array $input) {
            $input['title'] = 'Renamed page';
            $input['is_published'] = '0';
            $input['blocks']['i0']['data']['title'] = 'A new banner title';
            $input['blocks']['i1']['data']['is_hidden'] = '1';
            $input['blocks']['i9']['data']['items'] = array_reverse($input['blocks']['i9']['data']['items'] ?? []); // tiles: nothing to reverse is fine
            // remove the "map" section and swap the first two sections
            unset($input['blocks']['i14']);
            $input['blocks'] = ['i1' => $input['blocks']['i1'], 'i0' => $input['blocks']['i0']] + $input['blocks'];

            return $input;
        })->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $page->refresh();
        $this->assertSame('Renamed page', $page->title);
        $this->assertFalse($page->is_published);
        $this->assertCount(22, $page->blocks);
        $this->assertSame(['story', 'banner'], array_slice(array_column($page->blocks, 'type'), 0, 2));
        $this->assertTrue($page->blocks[0]['data']['is_hidden']);
        $this->assertSame('A new banner title', $page->blocks[1]['data']['title']);
        $this->assertNotContains('map', array_column($page->blocks, 'type'));
        $this->assertSame(['c02', 'c01'], array_slice(array_column($page->blocks, 'id'), 0, 2)); // the ids go with their sections
    }

    public function test_a_section_added_in_the_form_gets_an_id_and_its_defaults(): void
    {
        $this->signInAs('Content Editor');
        $page = $this->page(['blocks' => [['id' => 'c01', 'type' => 'banner', 'data' => ['is_hidden' => false, 'title' => 'Banner', 'image' => null]]]]);

        $this->submitEditForm('pages', $page->id, function (array $input) {
            $input['blocks']['n1abc'] = ['type' => 'map', 'id' => '', 'data' => ['is_hidden' => '0', 'title' => 'FIND US', 'lat' => '23.81', 'lng' => '90.41']];
            $input['blocks']['n2abc'] = ['type' => 'text_image', 'id' => '', 'data' => ['is_hidden' => '0', 'text' => '<p>Hi</p><script>x()</script>', 'image' => '', 'image_right' => '1']];
            $input['blocks']['n3abc'] = ['type' => 'not_a_section', 'id' => '', 'data' => ['title' => 'x']];

            return $input;
        })->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $blocks = $page->fresh()->blocks;
        $this->assertSame(['banner', 'map', 'text_image'], array_column($blocks, 'type')); // the unknown type is dropped
        $this->assertSame('c01', $blocks[0]['id']);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $blocks[1]['id']);
        $this->assertSame(23.81, $blocks[1]['data']['lat']);
        $this->assertStringStartsWith('<p>Hi</p>', $blocks[2]['data']['text']); // rich text is cleaned: the tag of the script is gone
        $this->assertStringNotContainsString('<script', $blocks[2]['data']['text']);
        $this->assertNull($blocks[2]['data']['image']);
        $this->assertTrue($blocks[2]['data']['image_right']);
    }

    public function test_the_type_of_a_page_can_not_be_changed(): void
    {
        $this->signInAs('Admin');
        $page = $this->page(['type' => 'news_index', 'data' => ['subtitle' => 'x']]);

        $this->submitEditForm('pages', $page->id, fn (array $input) => ['type' => 'home'] + $input)->assertRedirect('/admin/pages');
        $this->assertSame('news_index', $page->fresh()->type);
    }

    public function test_the_header_keys_are_saved_one_by_one_and_the_other_data_is_kept(): void
    {
        $this->signInAs('Content Editor');
        $filters = ['status' => [['id' => 1, 'name' => 'Ongoing']]];
        $page = $this->page(['slug' => 'projects', 'path' => 'projects', 'type' => 'projects_index', 'title' => 'Projects',
            'data' => ['header_title' => 'Old', 'header_image' => ['id' => 7, 'path' => 'cms/images/old.png', 'width' => 10], 'filter_criteria' => $filters, 'extra' => 'keep']]);

        $this->submitEditForm('pages', $page->id, function (array $input) {
            $input['data']['header_title'] = 'New heading';
            $input['data']['header_image'] = 'pages/new.png';

            return $input;
        })->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $data = $page->fresh()->data;
        $this->assertSame('New heading', $data['header_title']);
        $this->assertSame(['path' => 'pages/new.png'], $data['header_image']);
        $this->assertSame($filters, $data['filter_criteria']);
        $this->assertSame('keep', $data['extra']);

        // as in the old admin, an emptied header field is not written: the stored value stays (its save hook dropped null values)
        $this->submitEditForm('pages', $page->id, function (array $input) {
            $input['data']['header_title'] = '';
            $input['data']['header_image'] = '';

            return $input;
        })->assertRedirect('/admin/pages');
        $data = $page->fresh()->data;
        $this->assertSame('New heading', $data['header_title']);
        $this->assertSame(['path' => 'pages/new.png'], $data['header_image']);
        $this->assertSame('keep', $data['extra']);
    }

    public function test_saving_never_adds_empty_header_keys_to_the_data_of_a_page(): void
    {
        $this->signInAs('Content Editor');
        $page = $this->page(['type' => 'projects_index', 'data' => ['filter_criteria' => ['a' => 1]]]);
        $news = $this->page(['slug' => 'news', 'path' => 'news', 'type' => 'news_index', 'data' => null]);

        $this->submitEditForm('pages', $page->id)->assertRedirect('/admin/pages')->assertSessionHasNoErrors();
        $this->submitEditForm('pages', $news->id)->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        $this->assertSame(['filter_criteria' => ['a' => 1]], $page->fresh()->data);
        $this->assertNull($news->fresh()->data);
    }

    public function test_the_news_page_subtitle_is_saved_and_other_data_is_kept(): void
    {
        $this->signInAs('Content Editor');
        $page = $this->page(['type' => 'news_index', 'data' => ['subtitle' => 'Stay updated with us', 'other' => ['a' => 1]]]);

        $this->submitEditForm('pages', $page->id, fn (array $input) => ['data' => ['subtitle' => 'Fresh news']] + $input)->assertRedirect('/admin/pages');

        $this->assertSame(['subtitle' => 'Fresh news', 'other' => ['a' => 1]], $page->fresh()->data);
    }

    public function test_pages_without_header_or_sections_keep_their_data_untouched(): void
    {
        $this->signInAs('Content Editor');
        $team = $this->page(['type' => 'team_index', 'data' => null, 'blocks' => null]);
        $imported = $this->page(['blocks' => [['type' => 'basicpage_banner', 'value' => ['title' => 'Imported']]], 'data' => ['page_brief' => 'Brief']]);

        $this->submitEditForm('pages', $team->id)->assertRedirect('/admin/pages');
        $this->assertNull($team->fresh()->data);
        $this->assertNull($team->fresh()->blocks);

        // sections that are still in the imported shape are not part of the form: even a hand-made post cannot replace them
        $this->submitEditForm('pages', $imported->id, fn (array $input) => $input + ['blocks' => [['type' => 'banner', 'data' => ['title' => 'Injected']]]])->assertRedirect('/admin/pages');
        $this->assertSame([['type' => 'basicpage_banner', 'value' => ['title' => 'Imported']]], $imported->fresh()->blocks);
        $this->assertSame(['page_brief' => 'Brief'], $imported->fresh()->data);
    }

    // ---- validation --------------------------------------------------------------------------------------------------

    public function test_the_page_fields_are_checked(): void
    {
        $this->signInAs('Admin');
        $taken = $this->page(['slug' => 'taken', 'path' => 'taken']);
        $page = $this->page();

        $this->submitEditForm('pages', $page->id, fn (array $input) => ['title' => '', 'slug' => 'taken', 'seo_title' => str_repeat('a', 71), 'seo_description' => str_repeat('b', 201), 'og_image' => '../secret.png'] + $input)
            ->assertSessionHasErrors(['title', 'slug', 'seo_title', 'seo_description', 'og_image']);

        $this->submitEditForm('pages', $page->id, fn (array $input) => ['slug' => 'not a slug!'] + $input)->assertSessionHasErrors('slug');
        $this->submitEditForm('pages', $page->id, fn (array $input) => ['slug' => $page->slug] + $input)->assertSessionHasNoErrors(); // its own address is fine
        $this->assertSame('taken', $taken->fresh()->slug);
        $this->assertSame($page->title, $page->fresh()->title);
    }

    public function test_errors_land_on_the_section_and_the_row_they_belong_to(): void
    {
        $this->signInAs('Admin');
        $page = $this->page(['blocks' => $this->cmsBlocks()]);

        $this->submitEditForm('pages', $page->id, function (array $input) {
            $input['blocks']['i0']['data']['title'] = '';           // banner: title is required
            $input['blocks']['i4']['data']['items']['i1']['title'] = ''; // vision_mission: second card needs a title
            $input['blocks']['i9']['data']['items']['i0']['links']['i0']['url'] = 'not a web address'; // tiles > links
            $input['blocks']['i13']['data']['form'] = 'nope';       // form: not one of the forms
            $input['blocks']['i14']['data']['lat'] = '';            // map: latitude is required
            $input['blocks']['i21']['data']['group'] = 'other';     // team: not one of the groups
            $input['blocks']['i9']['data']['columns'] = '5';        // tiles: 3 or 4 per row

            return $input;
        })->assertRedirect()->assertSessionHasErrors([
            'blocks.i0.data.title', 'blocks.i4.data.items.i1.title', 'blocks.i9.data.items.i0.links.i0.url',
            'blocks.i13.data.form', 'blocks.i14.data.lat', 'blocks.i21.data.group', 'blocks.i9.data.columns',
        ]);

        $this->assertEquals($this->cmsBlocks(), $page->fresh()->blocks); // nothing was saved
    }

    public function test_the_error_notice_and_the_message_show_on_the_form_again(): void
    {
        $this->signInAs('Admin');
        $page = $this->page(['blocks' => $this->cmsBlocks()]);

        $this->submitEditForm('pages', $page->id, function (array $input) {
            $input['blocks']['i0']['data']['title'] = '';

            return $input;
        });

        $this->get("/admin/pages/{$page->id}/edit")->assertOk()->assertSee('Please fix the highlighted fields.');
    }

    public function test_every_home_section_can_be_on_the_page_only_once(): void
    {
        $this->signInAs('Admin');
        $blocks = $this->homeBlocks();
        $home = $this->homePage($blocks);

        $this->submitEditForm('pages', $home->id, function (array $input) {
            $input['blocks']['n1abc'] = ['type' => 'hero', 'id' => '', 'data' => ['is_hidden' => '0', 'title' => 'Second hero', 'slides' => ['i0' => ['image' => 'home/x.jpg']]]];

            return $input;
        })->assertRedirect()->assertSessionHasErrors('blocks');

        $this->assertEquals($blocks, $home->fresh()->blocks);

        // deleting one makes room for it again
        $this->submitEditForm('pages', $home->id, function (array $input) {
            unset($input['blocks']['i0']);
            $input['blocks']['n1abc'] = ['type' => 'hero', 'id' => '', 'data' => ['is_hidden' => '0', 'title' => 'New hero', 'slides' => ['i0' => ['image' => 'home/x.jpg']]]];

            return $input;
        })->assertRedirect('/admin/pages')->assertSessionHasNoErrors();
        $types = array_column($home->fresh()->blocks, 'type');
        $this->assertSame(1, count(array_keys($types, 'hero')));
        $this->assertCount(8, $types);
    }

    public function test_the_home_form_needs_a_project_picture_and_a_listed_project(): void
    {
        $this->signInAs('Admin');
        Project::create(['slug' => 'hidden-one', 'name' => 'Hidden', 'is_published' => false]);
        $home = $this->homePage();

        $this->submitEditForm('pages', $home->id, function (array $input) {
            $input['blocks']['i0']['data']['slides']['i0']['image'] = '';                  // hero slide: image is required
            $input['blocks']['i2']['data']['items']['i0']['project'] = 'hidden-one';       // only published projects can be featured
            $input['blocks']['i3']['data']['items']['i0']['value'] = 'many';               // numbers must be numbers
            $input['blocks']['i6']['data']['items']['i0']['companies']['i0']['url'] = 'x'; // company link must be a web address
            $input['blocks']['i1']['data']['vimeo_id'] = str_repeat('1', 21);              // at most 20 characters
            $input['blocks']['i3']['data']['items']['i0']['suffix'] = str_repeat('x', 11); // at most 10 characters

            return $input;
        })->assertSessionHasErrors([
            'blocks.i0.data.slides.i0.image', 'blocks.i2.data.items.i0.project', 'blocks.i3.data.items.i0.value',
            'blocks.i6.data.items.i0.companies.i0.url', 'blocks.i1.data.vimeo_id', 'blocks.i3.data.items.i0.suffix',
        ]);
    }

    public function test_a_link_may_be_a_site_path_or_a_full_address_but_not_just_a_word(): void
    {
        $this->signInAs('Admin');
        // the imported home page holds site paths as company links (the frontend opens them as they are)
        $blocks = $this->homeBlocks();
        $blocks[6]['data']['items'][0]['companies'] = [
            ['label' => 'Piling', 'url' => '/about-us/our-services'],
            ['label' => 'Partner', 'url' => 'https://partner.test/'],
            ['label' => 'No link', 'url' => ''],
        ];
        $home = $this->homePage($blocks);

        // saved as it is: nothing was changed, so nothing may be refused ("Please fix the highlighted fields.")
        $this->submitEditForm('pages', $home->id)->assertRedirect('/admin/pages')->assertSessionHasNoErrors();
        $companies = collect($home->fresh()->blocks)->firstWhere('type', 'businesses')['data']['items'][0]['companies'];
        $this->assertSame(['/about-us/our-services', 'https://partner.test/'], array_slice(array_column($companies, 'url'), 0, 2));

        // the same for the links of the photo tiles on the other pages
        $page = $this->page(['blocks' => $this->cmsBlocks()]);
        $this->submitEditForm('pages', $page->id, function (array $input) {
            $input['blocks']['i9']['data']['items']['i0']['links']['i0']['url'] = '/career';

            return $input;
        })->assertRedirect('/admin/pages')->assertSessionHasNoErrors();

        // a word without a slash or a scheme is neither a site path nor an address
        $this->submitEditForm('pages', $home->id, function (array $input) {
            $input['blocks']['i6']['data']['items']['i0']['companies']['i0']['url'] = 'about-us/our-services';

            return $input;
        })->assertSessionHasErrors(['blocks.i6.data.items.i0.companies.i0.url' => 'Use a path that starts with / or a full https:// link.']);
    }

    public function test_a_stored_file_path_must_stay_inside_the_public_folder(): void
    {
        $this->signInAs('Admin');
        $home = $this->homePage();

        $this->submitEditForm('pages', $home->id, function (array $input) {
            $input['blocks']['i0']['data']['slides']['i0']['image'] = '../../.env';
            $input['blocks']['i1']['data']['video_file'] = '/etc/passwd';

            return $input;
        })->assertSessionHasErrors(['blocks.i0.data.slides.i0.image', 'blocks.i1.data.video_file']);
    }

    // ---- the site is told ----------------------------------------------------------------------------------------------

    public function test_saving_a_page_forgets_the_cached_list_of_pages(): void
    {
        $this->signInAs('Admin');
        $page = $this->page();
        Cache::put('site.paths', ['old']);

        $this->submitEditForm('pages', $page->id)->assertRedirect('/admin/pages');

        $this->assertNull(Cache::get('site.paths'));
        $this->get('/admin/pages')->assertSee('Page saved.');
    }
}
