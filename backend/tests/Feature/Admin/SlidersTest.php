<?php

namespace Tests\Feature\Admin;

use App\Admin\Form\Schema;
use App\Admin\Resources\SliderResource;
use App\Models\Slide;
use App\Models\Slider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

class SlidersTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function slider(array $attributes = [], array $slides = []): Slider
    {
        $slider = Slider::create($attributes + ['name' => 'Home hero', 'key' => 'home-hero']);
        foreach ($slides as $i => $slide) {
            $slider->slides()->create($slide + ['sort_order' => $i + 1]);
        }

        return $slider;
    }

    private function titles(Slider $slider): array
    {
        return $slider->slides()->pluck('title')->all();
    }

    /** What the browser posts for a slider form: the slides are items with keys like i0, n3x. */
    private function form(array $slides, array $override = []): array
    {
        $keyed = [];
        foreach (array_values($slides) as $i => $slide) {
            $keyed['i'.$i] = $slide;
        }

        return $override + ['name' => 'Home hero', 'key' => 'home-hero', 'is_active' => '1', 'slides' => $keyed];
    }

    /** The number of slide items drawn in the form (the blank <template> is not counted). */
    private function renderedSlides(string $html): int
    {
        $html = preg_replace('#<template.*?</template>#s', '', $html);

        return substr_count($html, 'data-item data-prefix="slides[');
    }

    public function test_the_list_shows_name_key_slide_count_and_active_switch(): void
    {
        $this->signInAs('Content Editor');
        $this->slider([], [['title' => 'A'], ['title' => 'B']]);
        $this->slider(['name' => 'Footer strip', 'key' => 'footer']);

        $html = $this->get('/admin/sliders')->assertOk()->assertSee('Home hero')->assertSee('home-hero')->assertSee('Footer strip')->assertSee('Active')->getContent();
        $this->assertMatchesRegularExpression('#home-hero.*?badge[^>]*>\s*2\s*<#s', $html);
        $this->get('/admin/sliders?search=footer')->assertSee('Footer strip')->assertDontSee('Home hero');
    }

    public function test_the_new_form_has_all_the_fields_and_no_slides(): void
    {
        $this->signInAs('Admin');

        $html = $this->get('/admin/sliders/create')->assertOk()
            ->assertSee('Key (used by the website)')->assertSee('Lowercase, no spaces. Example: home-hero')
            ->assertSee('Drag the handle to reorder. Turn a slide off to hide it without deleting.')
            ->assertSee('Add slide')->assertSee('Image description (alt text, for SEO)')->assertSee('Button text')->assertSee('Button link')
            ->getContent();
        $this->assertSame(0, $this->renderedSlides($html));
    }

    public function test_create_saves_the_slider_and_its_slides_in_order(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/sliders', $this->form([
            ['title' => 'First', 'subtitle' => 'Sub', 'body' => 'Text', 'image' => 'sliders/one.jpg', 'image_alt' => 'A tower', 'link_label' => 'Read', 'link_url' => '/projects', 'is_active' => '1'],
            ['title' => 'Second', 'is_active' => '0'],
        ], ['description' => 'The big banner']))->assertRedirect('/admin/sliders');

        $slider = Slider::firstWhere('key', 'home-hero');
        $this->assertSame('The big banner', $slider->description);
        $this->assertTrue($slider->is_active);
        $slides = $slider->slides;
        $this->assertSame(['First', 'Second'], $slides->pluck('title')->all());
        $this->assertSame([1, 2], $slides->pluck('sort_order')->all());
        $this->assertSame('sliders/one.jpg', $slides[0]->image);          // a plain path, not {path}
        $this->assertSame(['Sub', 'Text', 'A tower', 'Read', '/projects'], [$slides[0]->subtitle, $slides[0]->body, $slides[0]->image_alt, $slides[0]->link_label, $slides[0]->link_url]);
        $this->assertTrue($slides[0]->is_active);
        $this->assertFalse($slides[1]->is_active);
        $this->assertNull($slides[1]->image);
        $this->assertNull($slides[1]->subtitle);                           // an empty box is stored as null
        $this->get('/admin/sliders')->assertSee('Slider created.');
    }

    public function test_a_slider_without_slides_can_be_created(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/sliders', ['name' => 'Empty', 'key' => 'empty'])->assertRedirect('/admin/sliders');

        $this->assertSame(0, Slider::firstWhere('key', 'empty')->slides()->count());
        $this->assertTrue(Slider::firstWhere('key', 'empty')->is_active === false); // a switch that is not posted is off
    }

    public function test_the_edit_page_draws_every_saved_slide_in_order_with_its_values(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider([], [
            ['title' => 'Third', 'sort_order' => 3, 'image' => 'sliders/c.jpg'],
            ['title' => 'First', 'sort_order' => 1, 'link_url' => '/projects'],
            ['title' => 'Second', 'sort_order' => 2, 'is_active' => false],
        ]);

        $html = $this->get("/admin/sliders/{$slider->id}/edit")->assertOk()
            ->assertSeeInOrder(['value="First"', 'value="Second"', 'value="Third"'], false)
            ->assertSee('value="/projects"', false)->assertSee('value="sliders/c.jpg"', false)
            ->assertSee('value="home-hero"', false)
            ->getContent();
        $this->assertSame(3, $this->renderedSlides($html));
        $this->assertSame($slider->slides()->count(), $this->renderedSlides($html));
        foreach ($slider->slides as $slide) {
            $this->assertStringContainsString('name="slides[i'.($slide->sort_order - 1).'][id]" value="'.$slide->id.'"', $html);
        }
    }

    public function test_the_form_state_is_the_slides_of_the_relation(): void
    {
        $slider = $this->slider([], [['title' => 'A', 'image' => 'sliders/a.jpg', 'is_active' => false], ['title' => 'B']]);

        $state = Schema::hydrate((new SliderResource)->fields(), $slider->refresh(), 'edit');

        $this->assertSame(['A', 'B'], array_column($state['slides'], 'title'));
        $this->assertSame('sliders/a.jpg', $state['slides'][0]['image']);
        $this->assertFalse($state['slides'][0]['is_active']);
        $this->assertTrue($state['slides'][1]['is_active']);
        $this->assertSame($slider->slides[0]->id, $state['slides'][0]['id']);
    }

    public function test_saving_an_untouched_form_changes_nothing(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider([], [
            ['title' => 'A', 'subtitle' => 's', 'body' => 'b', 'image' => 'sliders/a.jpg', 'image_alt' => 'alt', 'link_label' => 'go', 'link_url' => '/x'],
            ['title' => 'B', 'is_active' => false],
        ]);
        $before = Slide::orderBy('id')->get()->map->only(['id', 'slider_id', 'title', 'subtitle', 'body', 'image', 'image_alt', 'link_label', 'link_url', 'is_active', 'sort_order'])->all();

        $fields = (new SliderResource)->fields();
        $state = Schema::hydrate($fields, $slider->refresh(), 'edit');
        $this->put("/admin/sliders/{$slider->id}", $state)->assertSessionHasNoErrors()->assertRedirect('/admin/sliders');

        $after = Slide::orderBy('id')->get()->map->only(['id', 'slider_id', 'title', 'subtitle', 'body', 'image', 'image_alt', 'link_label', 'link_url', 'is_active', 'sort_order'])->all();
        $this->assertEquals($before, $after);
    }

    public function test_slides_can_be_added_removed_reordered_and_edited_in_one_save(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider([], [['title' => 'A'], ['title' => 'B'], ['title' => 'C']]);
        [$a, $b, $c] = $slider->slides->all();

        // C moves to the top, A is edited, B is removed, a new slide D is added at the end
        $this->put("/admin/sliders/{$slider->id}", $this->form([
            ['id' => $c->id, 'title' => 'C', 'is_active' => '1'],
            ['id' => $a->id, 'title' => 'A edited', 'is_active' => '1'],
            ['id' => '', 'title' => 'D', 'is_active' => '1'],
        ]))->assertRedirect('/admin/sliders');

        $this->assertSame(['C', 'A edited', 'D'], $this->titles($slider));
        $this->assertSame([1, 2, 3], $slider->slides()->pluck('sort_order')->all());
        $this->assertNull(Slide::find($b->id));                          // removed
        $this->assertSame('A edited', Slide::find($a->id)->title);       // the same row, edited
        $this->assertSame(1, Slide::find($c->id)->sort_order);           // the same row, moved
        $this->assertSame(3, $slider->slides()->count());
        $this->get('/admin/sliders')->assertSee('Slider saved.');
    }

    public function test_removing_every_slide_deletes_the_rows(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider([], [['title' => 'A'], ['title' => 'B']]);
        $other = $this->slider(['name' => 'Other', 'key' => 'other'], [['title' => 'Keep me']]);

        $this->put("/admin/sliders/{$slider->id}", ['name' => 'Home hero', 'key' => 'home-hero', 'is_active' => '1'])->assertRedirect('/admin/sliders');

        $this->assertSame(0, $slider->slides()->count());
        $this->assertSame(['Keep me'], $this->titles($other));           // another slider is not touched
    }

    public function test_a_duplicated_slide_becomes_a_new_row_and_keeps_the_original(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider([], [['title' => 'A', 'link_url' => '/x']]);
        $a = $slider->slides->first();

        // the "duplicate" button copies the hidden id too
        $this->put("/admin/sliders/{$slider->id}", $this->form([
            ['id' => $a->id, 'title' => 'A', 'link_url' => '/x', 'is_active' => '1'],
            ['id' => $a->id, 'title' => 'A copy', 'link_url' => '/x', 'is_active' => '1'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['A', 'A copy'], $this->titles($slider));
        $this->assertSame($a->id, $slider->slides()->first()->id);
        $this->assertSame(2, $slider->slides()->count());
    }

    public function test_a_slide_of_another_slider_cannot_be_taken_over(): void
    {
        $this->signInAs('Admin');
        $mine = $this->slider([], [['title' => 'Mine']]);
        $other = $this->slider(['name' => 'Other', 'key' => 'other'], [['title' => 'Theirs']]);
        $theirs = $other->slides->first();

        $this->put("/admin/sliders/{$mine->id}", $this->form([['id' => $theirs->id, 'title' => 'Hijacked', 'is_active' => '1']]))->assertSessionHasNoErrors();

        $this->assertSame('Theirs', $theirs->fresh()->title);
        $this->assertSame($other->id, $theirs->fresh()->slider_id);
        $this->assertSame(['Hijacked'], $this->titles($mine));            // it became a new slide of this slider
    }

    public function test_slide_errors_land_on_the_right_slide_and_nothing_is_saved(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider([], [['title' => 'A']]);

        $this->from("/admin/sliders/{$slider->id}/edit")->put("/admin/sliders/{$slider->id}", $this->form([
            ['title' => 'ok', 'is_active' => '1'],
            ['title' => str_repeat('t', 201), 'link_label' => str_repeat('l', 81), 'link_url' => str_repeat('u', 501), 'image' => '../x.jpg', 'is_active' => '1'],
        ], ['name' => '']))
            ->assertRedirect("/admin/sliders/{$slider->id}/edit")
            ->assertSessionHasErrors(['name', 'slides.i1.title', 'slides.i1.link_label', 'slides.i1.link_url', 'slides.i1.image']);

        $this->assertSame(['A'], $this->titles($slider));                 // the old slides are still there
        $this->assertSame('Home hero', $slider->fresh()->name);
    }

    public function test_the_form_shows_a_slide_error_under_its_own_slide_and_keeps_what_was_typed(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider();

        $response = $this->from("/admin/sliders/{$slider->id}/edit")->put("/admin/sliders/{$slider->id}", $this->form([
            ['title' => 'Kept title', 'is_active' => '1'],
            ['title' => str_repeat('t', 201), 'is_active' => '1'],
        ]));
        $html = $this->followRedirects($response)->assertOk()->getContent();

        $this->assertSame(2, $this->renderedSlides($html));
        $this->assertStringContainsString('value="Kept title"', $html);
        $this->assertStringContainsString('must not be greater than 200 characters', $html);
        $this->assertSame(1, substr_count($html, 'has-error'));           // one field is marked, not the whole form
    }

    public function test_the_slider_fields_are_checked(): void
    {
        $this->signInAs('Admin');
        $this->slider();

        $this->from('/admin/sliders/create')->post('/admin/sliders', ['name' => '', 'key' => ''])->assertSessionHasErrors(['name', 'key']);
        $this->post('/admin/sliders', ['name' => 'X', 'key' => 'has space'])->assertSessionHasErrors(['key']);
        $this->post('/admin/sliders', ['name' => 'X', 'key' => 'home-hero'])->assertSessionHasErrors(['key']);   // unique
        $this->post('/admin/sliders', ['name' => str_repeat('n', 121), 'key' => str_repeat('k', 81)])->assertSessionHasErrors(['name', 'key']);
        $this->assertSame(1, Slider::count());
    }

    public function test_a_slider_may_keep_its_own_key(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider();

        $this->put("/admin/sliders/{$slider->id}", $this->form([], ['name' => 'Renamed']))->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $slider->fresh()->name);
    }

    public function test_the_switch_in_the_list_turns_the_slider_off(): void
    {
        $this->signInAs('Admin');
        $slider = $this->slider([], [['title' => 'A']]);

        $this->postJson("/admin/sliders/{$slider->id}/toggle", ['field' => 'is_active', 'value' => 0])->assertOk();

        $this->assertFalse($slider->fresh()->is_active);
        $this->getJson('/api/v1/sliders/home-hero')->assertNotFound();
    }

    public function test_the_website_gets_the_saved_slides_in_the_saved_order(): void
    {
        $this->signInAs('Admin');
        $this->post('/admin/sliders', $this->form([
            ['title' => 'B', 'is_active' => '1'],
            ['title' => 'Hidden', 'is_active' => '0'],
            ['title' => 'A', 'is_active' => '1', 'image' => 'sliders/a.jpg'],
        ]))->assertRedirect('/admin/sliders');

        $json = $this->getJson('/api/v1/sliders/home-hero')->assertOk()->json();
        $this->assertSame(['B', 'A'], array_column($json['slides'], 'title'));
        $this->assertStringEndsWith('sliders/a.jpg', $json['slides'][1]['image']);
    }

    public function test_deleting_a_slider_deletes_its_slides_and_the_row_button_and_bulk_delete_work(): void
    {
        $this->signInAs('Admin');
        $a = $this->slider([], [['title' => 'A1'], ['title' => 'A2']]);
        $b = $this->slider(['name' => 'B', 'key' => 'b'], [['title' => 'B1']]);
        $c = $this->slider(['name' => 'C', 'key' => 'c'], [['title' => 'C1']]);

        $this->get('/admin/sliders')->assertSee('data-confirm', false);   // a delete button on every row
        $this->delete("/admin/sliders/{$a->id}")->assertRedirect('/admin/sliders');
        $this->assertSame(0, Slide::where('slider_id', $a->id)->count());
        $this->get('/admin/sliders')->assertSee('Slider deleted.');

        $this->post('/admin/sliders/bulk-delete', ['ids' => [$b->id, $c->id]])->assertRedirect('/admin/sliders');
        $this->assertSame(0, Slider::count());
        $this->assertSame(0, Slide::count());
        $this->get('/admin/sliders')->assertSee('2 sliders deleted.');
    }

    public function test_the_sales_team_cannot_open_it(): void
    {
        $this->signInAs('Sales Agent');
        $slider = $this->slider();

        $this->get('/admin/sliders')->assertRedirect(route('admin.dashboard'));
        $this->get("/admin/sliders/{$slider->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->put("/admin/sliders/{$slider->id}", $this->form([['title' => 'x']]))->assertForbidden();
        $this->assertSame(0, Slide::count());
    }
}
