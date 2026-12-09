<?php

namespace Tests\Feature\Admin;

use App\Models\MediaAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** Media assets are read-only in the admin (as in the old one: "Phase 1 read-only"). */
class MediaAssetsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function asset(array $attributes = []): MediaAsset
    {
        static $n = 0;
        $n++;

        return MediaAsset::create($attributes + [
            'wagtail_id' => 1000 + $n, 'title' => 'Picture '.$n, 'alt' => 'Alt '.$n, 'path' => "cms/images/{$n}.jpg",
            'source_url' => "https://cms.example.com/{$n}.jpg", 'width' => 1200, 'height' => 630, 'bytes' => 332829,
        ]);
    }

    public function test_the_list_shows_every_column_with_numbers_written_with_separators(): void
    {
        $this->signInAs('Content Editor');
        $this->asset(['title' => 'Tower view', 'wagtail_id' => 2835, 'bytes' => 1880644, 'width' => 3499, 'height' => 2645]);

        $this->get('/admin/media-assets')->assertOk()
            ->assertSee('Tower view')->assertSee('Wagtail ID')->assertSee('Source url')->assertSee('Bytes')
            ->assertSee('2,835')->assertSee('1,880,644')->assertSee('3,499')->assertSee('2,645')
            ->assertSee('cms/images/')->assertSee('https://cms.example.com/');
    }

    public function test_the_list_has_no_buttons_checkboxes_or_links_to_edit(): void
    {
        $this->signInAs('Super Admin');
        $a = $this->asset();

        $html = $this->get('/admin/media-assets')->assertOk()->getContent();
        $this->assertStringNotContainsString('New media asset', $html);
        $this->assertStringNotContainsString('data-select-row', $html);
        $this->assertStringNotContainsString('data-select-all', $html);
        $this->assertStringNotContainsString("/admin/media-assets/{$a->id}/edit", $html);
        $this->assertStringNotContainsString('data-href', $html);
        $this->assertStringNotContainsString('Delete selected', $html);
    }

    public function test_the_list_can_be_searched_sorted_and_paged(): void
    {
        $this->signInAs('Admin');
        $this->asset(['title' => 'Small one', 'bytes' => 100, 'alt' => 'x', 'path' => 'p/1.jpg', 'source_url' => 'https://a.test/1']);
        $this->asset(['title' => 'Big one', 'bytes' => 900, 'alt' => 'y', 'path' => 'p/2.jpg', 'source_url' => 'https://a.test/2']);
        $this->asset(['title' => 'Medium', 'bytes' => 500, 'alt' => 'z', 'path' => 'p/3.jpg', 'source_url' => 'https://a.test/3']);

        $this->get('/admin/media-assets?search=big')->assertSee('Big one')->assertDontSee('Small one');
        $this->get('/admin/media-assets?search=p%2F3')->assertSee('Medium')->assertDontSee('Big one');   // searches the path too
        $this->get('/admin/media-assets?sort=bytes&dir=desc')->assertSeeInOrder(['Big one', 'Medium', 'Small one']);
        $this->get('/admin/media-assets?sort=bytes&dir=asc')->assertSeeInOrder(['Small one', 'Medium', 'Big one']);
        $this->get('/admin/media-assets')->assertSeeInOrder(['Small one', 'Big one', 'Medium']);          // oldest first, like the old list

        foreach (range(1, 25) as $i) {
            $this->asset(['title' => "Filler {$i}"]);
        }
        $this->get('/admin/media-assets?per_page=20')->assertSee('Showing 1 to 20 of 28');
    }

    public function test_nothing_can_be_created_edited_or_deleted(): void
    {
        $this->signInAs('Super Admin');
        $a = $this->asset(['title' => 'Untouchable']);
        $count = MediaAsset::count();

        $this->get('/admin/media-assets/create')->assertRedirect(route('admin.dashboard'));
        $this->get("/admin/media-assets/{$a->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/media-assets', ['title' => 'New'])->assertForbidden();
        $this->put("/admin/media-assets/{$a->id}", ['title' => 'Changed'])->assertForbidden();
        $this->delete("/admin/media-assets/{$a->id}")->assertForbidden();
        $this->post('/admin/media-assets/bulk-delete', ['ids' => [$a->id]])->assertForbidden();
        $this->postJson("/admin/media-assets/{$a->id}/toggle", ['field' => 'title', 'value' => 1])->assertForbidden();

        $this->assertSame($count, MediaAsset::count());
        $this->assertSame('Untouchable', $a->fresh()->title);
    }

    public function test_the_sales_team_cannot_open_the_list(): void
    {
        $this->signInAs('Sales Agent');

        $this->get('/admin/media-assets')->assertRedirect(route('admin.dashboard'));
    }
}
