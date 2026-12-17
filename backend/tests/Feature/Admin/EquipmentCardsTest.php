<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** pages:equipment-cards turns the plain equipment list on "Our Equipment" into picture cards. */
class EquipmentCardsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function equipmentPage(): Page
    {
        return Page::create([
            'slug' => 'our-equipment', 'path' => 'about-us/our-equipment', 'type' => 'basic', 'title' => 'Our Equipment', 'is_published' => true,
            'blocks' => [
                ['id' => 'b1', 'type' => 'banner', 'data' => ['title' => 'Our Equipment']],
                ['id' => 'b2', 'type' => 'intro', 'data' => ['title' => 'Piling equipment', 'text' => '<p>Intro.</p>']],
                ['id' => 'b3', 'type' => 'richtext', 'data' => ['text' => '<ul><li><strong>500 ton capacity</strong> — Sunward HSPD</li></ul>']],
                ['id' => 'b4', 'type' => 'full_image', 'data' => ['title' => '']],
            ],
        ]);
    }

    public function test_the_list_becomes_cards_in_the_same_place(): void
    {
        $this->equipmentPage();

        $this->artisan('pages:equipment-cards')->assertSuccessful();

        $blocks = Page::where('slug', 'our-equipment')->first()->blocks;
        $this->assertSame(['banner', 'intro', 'cards', 'full_image'], array_column($blocks, 'type'));
        $cards = $blocks[2]['data'];
        $this->assertSame(4, $cards['columns']);
        $this->assertCount(19, $cards['items']);
        $this->assertSame('Sunward HSPD', $cards['items'][0]['title']);
        $this->assertSame('500 ton', $cards['items'][0]['badge']);
        $this->assertSame('pilestone/images/equipment/sunward-hspd.webp', $cards['items'][0]['image']['path']);
    }

    public function test_a_photo_credit_paragraph_from_an_older_run_is_dropped(): void
    {
        $page = $this->equipmentPage();
        $page->blocks = array_merge($page->blocks, [['id' => 'equipment-credits', 'type' => 'richtext', 'data' => ['text' => '<p><small>Photos from somewhere.</small></p>']]]);
        $page->save();

        $this->artisan('pages:equipment-cards')->assertSuccessful();

        $blocks = Page::where('slug', 'our-equipment')->first()->blocks;
        $this->assertSame(['banner', 'intro', 'cards', 'full_image'], array_column($blocks, 'type'));
        $this->assertNotContains('equipment-credits', array_column($blocks, 'id'));
    }

    public function test_running_it_again_changes_nothing(): void
    {
        $this->equipmentPage();
        $this->artisan('pages:equipment-cards')->assertSuccessful();
        $first = Page::where('slug', 'our-equipment')->first()->blocks;

        $this->artisan('pages:equipment-cards')->assertSuccessful();

        $this->assertSame($first, Page::where('slug', 'our-equipment')->first()->blocks);
    }

    public function test_a_dry_run_saves_nothing(): void
    {
        $this->equipmentPage();

        $this->artisan('pages:equipment-cards --dry-run')->assertSuccessful();

        $this->assertSame('richtext', Page::where('slug', 'our-equipment')->first()->blocks[2]['type']);
    }

    public function test_the_api_gives_the_cards_with_picture_urls_and_the_small_label(): void
    {
        $this->equipmentPage();
        $this->artisan('pages:equipment-cards')->assertSuccessful();

        $json = $this->getJson('/api/v1/pages/about-us/our-equipment')->assertOk()->json();
        $cards = collect($json['blocks'])->firstWhere('type', 'cards')['data'];

        $this->assertSame(4, $cards['columns']);
        $this->assertSame('500 ton', $cards['items'][0]['badge']);
        $this->assertStringEndsWith('/storage/pilestone/images/equipment/sunward-hspd.webp', $cards['items'][0]['image']['url']);
    }

    public function test_the_page_form_offers_the_card_size_and_the_small_label(): void
    {
        $page = $this->equipmentPage();
        $this->artisan('pages:equipment-cards')->assertSuccessful();
        $this->signInAs('Admin');

        $this->get('/admin/pages/'.$page->id.'/edit')->assertOk()->assertSee('4 per row (smaller cards)', false)->assertSee('Small label on the picture');
    }

    public function test_it_stops_when_the_page_is_missing(): void
    {
        $this->artisan('pages:equipment-cards')->assertFailed();
    }
}
