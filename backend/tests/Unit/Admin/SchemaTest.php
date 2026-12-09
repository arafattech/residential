<?php

namespace Tests\Unit\Admin;

use App\Admin\Form\Block;
use App\Admin\Form\Field;
use App\Admin\Form\Schema;
use App\Models\Page;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** How a form value becomes stored data and back. This one class decides it for every resource. */
class SchemaTest extends TestCase
{
    private function fields(): array
    {
        return [
            Field::text('title')->required()->max(10),
            Field::number('order')->default(5),
            Field::toggle('on'),
            Field::select('kind', ['x' => 'One', 'y' => 'Two']),
            Field::select('tags', ['a' => 'A', 'b' => 'B'])->multiple(),
            Field::image('hero'),
            Field::images('gallery'),
            Field::rich('body'),
            Field::wordList('words'),
            Field::text('data.header_title'),
            Field::builder('blocks', [
                Block::make('text', 'Text', [Field::text('heading')->required(), Field::image('pic')]),
                Block::make('faq', 'FAQ', [Field::repeater('items', [Field::text('q')->required(), Field::text('a')])]),
            ]),
        ];
    }

    public function test_input_names_use_brackets_and_error_keys_use_dots(): void
    {
        $this->assertSame('title', Schema::inputName('', 'title'));
        $this->assertSame('data[header_title]', Schema::inputName('', 'data.header_title'));
        $this->assertSame('blocks[i0][data][heading]', Schema::inputName('blocks[i0][data]', 'heading'));
        $this->assertSame('blocks.i0.data.heading', Schema::errorKey('blocks.i0.data', 'heading'));
    }

    public function test_images_become_objects_with_a_path_and_come_back_as_plain_paths(): void
    {
        $stored = Schema::dehydrate($this->fields(), ['title' => 'x', 'hero' => 'a/b.jpg', 'gallery' => ['1.jpg', '', '2.jpg']], null, 'create');

        $this->assertSame(['path' => 'a/b.jpg'], $stored['hero']);
        $this->assertSame([['path' => '1.jpg'], ['path' => '2.jpg']], $stored['gallery']);

        $page = new Page(['hero' => ['path' => 'a/b.jpg', 'alt' => 'old'], 'gallery' => [['path' => '1.jpg'], '2.jpg']]);
        $form = Schema::hydrate([Field::image('hero'), Field::images('gallery')], $page);
        $this->assertSame('a/b.jpg', $form['hero']);
        $this->assertSame(['1.jpg', '2.jpg'], $form['gallery']);
    }

    public function test_scalars_are_cast_like_the_old_forms(): void
    {
        $stored = Schema::dehydrate($this->fields(), ['order' => '', 'kind' => 'y', 'tags' => ['a', ''], 'on' => '1', 'body' => ''], null, 'create');

        $this->assertSame(5, $stored['order']);          // empty number falls back to its default
        $this->assertSame('y', $stored['kind']);          // text options stay text
        $this->assertSame(['a'], $stored['tags']);
        $this->assertTrue($stored['on']);
        $this->assertNull($stored['body']);               // empty rich text is null
        $this->assertFalse(Schema::dehydrate([Field::toggle('on')], [], null, 'create')['on']);
        $this->assertSame(3, Schema::dehydrate([Field::select('n', [1 => 'a', 3 => 'c'])], ['n' => '3'], null, 'create')['n']);
    }

    public function test_rich_text_is_cleaned_on_the_way_in(): void
    {
        $stored = Schema::dehydrate([Field::rich('body')], ['body' => '<p onclick="x()">Hi</p><script>alert(1)</script>'], null, 'create');

        $this->assertStringNotContainsString('script', $stored['body']);
        $this->assertStringNotContainsString('onclick', $stored['body']);
        $this->assertStringContainsString('Hi', $stored['body']);
    }

    public function test_builder_blocks_are_saved_as_id_type_data_in_posted_order(): void
    {
        $stored = Schema::dehydrate($this->fields(), ['blocks' => [
            'n2' => ['type' => 'faq', 'id' => '', 'data' => ['items' => ['i0' => ['q' => 'Q1', 'a' => 'A1'], 'i1' => ['q' => 'Q2', 'a' => '']]]],
            'i0' => ['type' => 'text', 'id' => 'keep-me', 'data' => ['heading' => 'Hello', 'pic' => 'x.jpg']],
            'bad' => ['type' => 'gone', 'data' => []],
        ]], null, 'create')['blocks'];

        $this->assertSame(['faq', 'text'], array_column($stored, 'type'));
        $this->assertNotEmpty($stored[0]['id']);                       // a new block gets an id
        $this->assertSame('keep-me', $stored[1]['id']);                // an old one keeps it
        $this->assertSame([['q' => 'Q1', 'a' => 'A1'], ['q' => 'Q2', 'a' => null]], $stored[0]['data']['items']);
        $this->assertSame(['path' => 'x.jpg'], $stored[1]['data']['pic']);
    }

    public function test_builder_hydrates_back_to_the_same_shape(): void
    {
        $blocks = [['id' => 'a', 'type' => 'text', 'data' => ['heading' => 'Hi', 'pic' => ['path' => 'p.jpg']]], ['id' => 'b', 'type' => 'unknown', 'data' => []]];
        $form = Schema::hydrate($this->fields(), new Page(['blocks' => $blocks]));

        $this->assertCount(1, $form['blocks']);                        // unknown block types are dropped
        $this->assertSame(['id' => 'a', 'type' => 'text', 'data' => ['heading' => 'Hi', 'pic' => 'p.jpg']], $form['blocks'][0]);
    }

    public function test_a_simple_repeater_is_a_plain_list_of_words(): void
    {
        $stored = Schema::dehydrate([Field::wordList('words')], ['words' => ['i0' => ['word' => ' one '], 'i1' => ['word' => ''], 'i2' => ['word' => 'two']]], null, 'create');
        $this->assertSame(['one', 'two'], $stored['words']);

        $this->assertSame([['word' => 'one'], ['word' => 'two']], Schema::hydrate([Field::wordList('words')], new Page(['words' => ['one', 'two']]))['words']);
    }

    public function test_a_dotted_name_changes_one_key_inside_a_json_column(): void
    {
        $page = new Page(['data' => ['header_title' => 'Old', 'keep' => 'me']]);

        Schema::fill($page, ['data.header_title' => 'New', 'data.other' => 'x']);

        $this->assertSame(['header_title' => 'New', 'keep' => 'me', 'other' => 'x'], $page->data);
    }

    public function test_a_field_hidden_by_show_when_is_neither_checked_nor_saved(): void
    {
        $fields = [
            Field::select('type', ['a' => 'A', 'b' => 'B'])->required(),
            Field::text('land_size')->required()->showWhen('type', ['b']),
        ];

        $this->assertSame([], Schema::rules($fields, ['type' => 'a'], new Page, null, 'create')[0]['land_size'] ?? []);
        $this->assertArrayNotHasKey('land_size', Schema::dehydrate($fields, ['type' => 'a'], null, 'create'));
        $this->assertArrayHasKey('land_size', Schema::rules($fields, ['type' => 'b'], new Page, null, 'create')[0]);
        $this->assertSame('9', Schema::dehydrate($fields, ['type' => 'b', 'land_size' => '9'], null, 'create')['land_size']);
    }

    public function test_server_side_visibility_removes_fields_from_the_form(): void
    {
        $fields = [Field::section('S', [Field::text('a'), Field::text('b')->visible(fn ($record) => $record?->slug === 'home')])];

        $names = fn ($record) => array_map(fn ($f) => $f->name, Schema::dataFields($fields, $record, 'edit'));

        $this->assertSame(['a'], $names(new Page(['slug' => 'about'])));
        $this->assertSame(['a', 'b'], $names(new Page(['slug' => 'home'])));
    }

    public function test_errors_land_on_the_right_block_and_item(): void
    {
        $input = ['title' => 'way too long for ten', 'blocks' => [
            'i0' => ['type' => 'text', 'data' => ['heading' => '']],
            'n1' => ['type' => 'faq', 'data' => ['items' => ['i0' => ['q' => 'ok'], 'i1' => ['q' => '']]]],
        ]];

        [$rules, $names] = Schema::rules($this->fields(), $input, new Page, null, 'create');
        $errors = Validator::make($input, $rules, [], $names)->errors();

        $this->assertTrue($errors->has('title'));
        $this->assertTrue($errors->has('blocks.i0.data.heading'));
        $this->assertTrue($errors->has('blocks.n1.data.items.i1.q'));
        $this->assertFalse($errors->has('blocks.n1.data.items.i0.q'));
    }

    public function test_stored_file_paths_must_stay_inside_the_public_disk(): void
    {
        $input = ['title' => 'x', 'hero' => '../../.env', 'gallery' => ['/etc/passwd']];
        [$rules, $names] = Schema::rules($this->fields(), $input, new Page, null, 'create');
        $errors = Validator::make($input, $rules, [], $names)->errors();

        $this->assertTrue($errors->has('hero'));
        $this->assertTrue($errors->has('gallery.0'));
    }

    public function test_defaults_of_a_new_record(): void
    {
        $values = Schema::defaults($this->fields(), 'create');

        $this->assertSame(5, $values['order']);
        $this->assertFalse($values['on']);
        $this->assertSame([], $values['blocks']);
        $this->assertSame([], $values['gallery']);
    }
}
