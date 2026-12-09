<?php

namespace Tests\Feature\Admin;

use App\Admin\Form\Schema;
use App\Admin\Resources\IconResource;
use App\Models\Icon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

class IconsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private const SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M0 0h24"/></svg>';

    private const DIRTY = '<svg viewBox="0 0 24 24" onload="a()"><script>alert(1)</script><a href="javascript:alert(2)"><path onclick="b()" d="M0 0"/></a></svg>';

    private function icon(array $attributes = []): Icon
    {
        return Icon::create($attributes + ['key' => 'custom-pool', 'label' => 'Pool', 'svg' => self::SVG]);
    }

    private function form(array $override = []): array
    {
        return $override + ['label' => 'Gym', 'key' => 'custom-gym', 'svg' => self::SVG];
    }

    public function test_the_list_shows_a_small_picture_of_every_icon(): void
    {
        $this->signInAs('Content Editor');
        $this->icon(['label' => 'Zebra', 'key' => 'zebra']);
        $this->icon(['label' => 'Alpha', 'key' => 'alpha', 'svg' => self::DIRTY]); // old rows may hold unclean code: the list cleans it too

        $html = $this->get('/admin/icons')->assertOk()->assertSeeInOrder(['Alpha', 'Zebra'])->assertSee('New icon')->getContent();   // by label
        $this->assertStringContainsString('<svg style="width:100%;height:100%" xmlns="http://www.w3.org/2000/svg"', $html);
        $this->assertStringContainsString('width:34px;height:34px', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringNotContainsString('onload=', $html);
        $this->get('/admin/icons?search=zeb')->assertSee('zebra')->assertDontSee('alpha');
        $this->get('/admin/icons?sort=label&dir=desc')->assertSeeInOrder(['Zebra', 'Alpha']);
    }

    public function test_the_new_form_has_the_file_reader_the_code_box_and_the_preview(): void
    {
        $this->signInAs('Admin');

        $html = $this->get('/admin/icons/create')->assertOk()
            ->assertSee('Shown when picking an amenity.')
            ->assertSee('Internal name, for example custom-pool. Projects refer to the icon by this name, so do not change it for icons already in use.')
            ->assertSee('Upload an SVG file')->assertSee('Choose the .svg file from your computer (up to 200 KB).')
            ->assertSee('SVG code')->assertSee('Filled in automatically when you upload a file. You can also paste the code here by hand.')
            ->assertSee('The icon preview shows here.')
            ->getContent();
        $this->assertStringContainsString('data-filereader data-into="svg"', $html);   // the browser puts the file text into the "svg" box
        $this->assertStringContainsString('name="svg"', $html);
        $this->assertStringNotContainsString('name="svg_file"', $html);               // the file itself is never posted
    }

    public function test_create_stores_clean_svg(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/icons', $this->form(['svg' => self::DIRTY]))->assertRedirect('/admin/icons');

        $icon = Icon::firstWhere('key', 'custom-gym');
        $this->assertSame('Gym', $icon->label);
        $this->assertStringNotContainsString('script', $icon->svg);
        $this->assertStringNotContainsString('onload', $icon->svg);
        $this->assertStringNotContainsString('onclick', $icon->svg);
        $this->assertStringNotContainsString('javascript:', $icon->svg);
        $this->assertStringContainsString('<path', $icon->svg);
        $this->get('/admin/icons')->assertSee('Icon created.');
    }

    public function test_an_uploaded_files_text_is_not_stored_as_a_file(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/icons', $this->form(['svg_file' => 'ignored.svg']))->assertRedirect('/admin/icons');

        $this->assertSame(1, Icon::count());
        $this->assertArrayNotHasKey('svg_file', Icon::first()->getAttributes());
    }

    public function test_text_that_is_not_svg_is_refused_with_the_old_message(): void
    {
        $this->signInAs('Admin');
        $message = 'This is not SVG code. Upload an .svg file above, or paste the code that starts with <svg and ends with </svg>.';

        $this->from('/admin/icons/create')->post('/admin/icons', $this->form(['svg' => 'hello world']))
            ->assertRedirect('/admin/icons/create')->assertSessionHasErrors(['svg' => $message]);
        $this->post('/admin/icons', $this->form(['svg' => '<svg viewBox="0 0 1 1">']))->assertSessionHasErrors(['svg' => $message]);
        $this->post('/admin/icons', $this->form(['svg' => '<script>alert(1)</script>']))->assertSessionHasErrors(['svg']);
        $this->assertSame(0, Icon::count());
    }

    public function test_the_fields_are_checked(): void
    {
        $this->signInAs('Admin');
        $this->icon();

        $this->post('/admin/icons', ['label' => '', 'key' => '', 'svg' => ''])->assertSessionHasErrors(['label', 'key', 'svg']);
        $this->post('/admin/icons', $this->form(['key' => 'has space']))->assertSessionHasErrors(['key']);
        $this->post('/admin/icons', $this->form(['key' => 'custom-pool']))->assertSessionHasErrors(['key']);      // unique
        $this->post('/admin/icons', $this->form(['label' => str_repeat('l', 121), 'key' => str_repeat('k', 121)]))->assertSessionHasErrors(['label', 'key']);
        $this->post('/admin/icons', $this->form(['svg' => '<svg>'.str_repeat('x', 204800).'</svg>']))->assertSessionHasErrors(['svg']);   // over 200 KB
        $this->assertSame(1, Icon::count());
    }

    public function test_update_keeps_the_key_and_cleans_the_new_code(): void
    {
        $this->signInAs('Admin');
        $icon = $this->icon();

        $this->put("/admin/icons/{$icon->id}", $this->form(['label' => 'Swimming pool', 'key' => 'custom-pool', 'svg' => self::DIRTY]))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/icons');

        $icon->refresh();
        $this->assertSame('Swimming pool', $icon->label);
        $this->assertStringNotContainsString('script', $icon->svg);
        $this->get('/admin/icons')->assertSee('Icon saved.');
    }

    public function test_the_edit_page_shows_the_saved_code_and_its_preview(): void
    {
        $this->signInAs('Admin');
        $icon = $this->icon();

        $html = $this->get("/admin/icons/{$icon->id}/edit")->assertOk()->assertSee('value="custom-pool"', false)->assertSee('value="Pool"', false)->getContent();
        $this->assertStringContainsString(e(self::SVG), $html);                                           // in the code box
        $this->assertStringContainsString('width:56px;height:56px', $html);                              // the preview tile
        $this->assertStringContainsString('<svg style="width:100%;height:100%" xmlns=', $html);
        $this->assertStringNotContainsString('The icon preview shows here.', $html);
    }

    public function test_saving_an_untouched_icon_changes_nothing(): void
    {
        $this->signInAs('Admin');
        $icon = $this->icon();
        $before = $icon->svg;

        $state = Schema::hydrate((new IconResource)->fields(), $icon, 'edit');
        $this->put("/admin/icons/{$icon->id}", $state)->assertSessionHasNoErrors();

        $this->assertSame($before, $icon->fresh()->svg);
        $this->assertSame('custom-pool', $icon->fresh()->key);
    }

    public function test_the_preview_follows_the_code_while_typing_and_is_always_clean(): void
    {
        $this->signInAs('Admin');

        $html = $this->postJson('/admin/icons/live/preview', ['state' => ['svg' => self::DIRTY]])->assertOk()->json('html');
        $this->assertStringContainsString('<svg style="width:100%;height:100%" viewBox="0 0 24 24"', $html);
        $this->assertStringContainsString('<path', $html);
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onload', $html);
        $this->assertStringNotContainsString('onclick', $html);

        $this->postJson('/admin/icons/live/preview', ['state' => ['svg' => 'hello']])->assertOk()->assertJsonPath('html', fn ($h) => str_contains($h, 'The icon preview shows here.'));
        $this->postJson('/admin/icons/live/preview', ['state' => []])->assertOk()->assertJsonPath('html', fn ($h) => str_contains($h, 'The icon preview shows here.'));
        $this->postJson('/admin/icons/live/nothing', ['state' => []])->assertNotFound();
    }

    public function test_delete_and_bulk_delete(): void
    {
        $this->signInAs('Admin');
        $a = $this->icon();
        $b = $this->icon(['key' => 'b', 'label' => 'B']);
        $c = $this->icon(['key' => 'c', 'label' => 'C']);

        $this->delete("/admin/icons/{$a->id}")->assertRedirect('/admin/icons');
        $this->assertNull(Icon::find($a->id));
        $this->post('/admin/icons/bulk-delete', ['ids' => [$b->id, $c->id]])->assertRedirect('/admin/icons');
        $this->assertSame(0, Icon::count());
        $this->get('/admin/icons')->assertSee('2 icons deleted.');
    }

    public function test_the_sales_team_cannot_open_it(): void
    {
        $this->signInAs('Sales Manager');

        $this->get('/admin/icons')->assertRedirect(route('admin.dashboard'));
        $this->postJson('/admin/icons/live/preview', ['state' => []])->assertForbidden();
        $this->post('/admin/icons', $this->form())->assertForbidden();
        $this->assertSame(0, Icon::count());
    }
}
