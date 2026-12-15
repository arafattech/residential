<?php

namespace App\Admin\Resources\Pages;

use App\Admin\Form\Block;
use App\Admin\Form\Field;
use App\Models\ContactForm;

/**
 * Content sections of ordinary pages (About, EHS, CSR ...): add, remove, reorder and edit.
 * Types (same as App\Support\CmsBlocks): banner, story, columns, logo_rationale, vision_mission, values, intro, cards, firsts,
 * tiles, logos, statement, contact_hero, form, map, testimonials, grid_text, text_image, text_float, richtext, heading, team, full_image.
 */
class CmsBlocksForm
{
    /** @var array<string, string>|null key => name of the forms, read once per form */
    private ?array $forms = null;

    public function builder(): Field
    {
        return Field::builder('blocks', $this->blocks())
            ->label('Page sections (in page order)')
            ->help('Drag to reorder. Delete a section to remove it from the page.')
            ->addLabel('Add section')
            ->collapsed()->cloneable();
    }

    /** @return array<string, string> */
    private function forms(): array
    {
        return $this->forms ??= ContactForm::query()->orderBy('name')->pluck('name', 'key')->all();
    }

    private function rich(string $name, string $label = 'Text'): Field
    {
        return Field::rich($name)->label($label);
    }

    private function img(string $name = 'image', string $label = 'Image'): Field
    {
        return Field::image($name, $label, 'pages');
    }

    /** @return list<Block> */
    private function blocks(): array
    {
        $active = fn () => SectionFields::inactive();

        return [
            Block::make('banner', 'Banner (title over a big image)', [
                $active(),
                Field::text('title')->required(),
                $this->img('image', 'Banner image'),
            ], 'photo'),

            Block::make('story', 'Story (heading, image, long text with READ MORE)', [
                $active(),
                Field::text('title')->help('Big heading on the left, for example Foundation.'),
                $this->img(),
                $this->rich('text'),
            ], 'document'),

            Block::make('columns', 'Two text columns', [
                $active(),
                Field::text('title'),
                $this->rich('left', 'Left column'),
                $this->rich('right', 'Right column'),
            ], 'columns'),

            Block::make('logo_rationale', 'Image with text (logo rationale)', [
                $active(),
                $this->img(),
                $this->rich('text'),
            ], 'star'),

            Block::make('vision_mission', 'Vision and Mission cards', [
                $active(),
                SectionFields::rows('items', [
                    Field::text('title')->required(),
                    Field::textarea('text', 3),
                    $this->img(),
                ])->itemLabel('title')->addLabel('Add card'),
            ], 'eye'),

            Block::make('values', 'Values (image and expandable list)', [
                $active(),
                Field::text('title'),
                $this->img(),
                $this->rich('text', 'Text under the image'),
                SectionFields::rows('items', [
                    Field::text('title')->required(),
                    Field::textarea('text', 2),
                ])->itemLabel('title')->addLabel('Add value'),
            ], 'list'),

            Block::make('intro', 'Centered heading and paragraph', [
                $active(),
                Field::text('title'),
                $this->rich('text'),
            ], 'bars'),

            Block::make('cards', 'Cards (image, title, text)', [
                $active(),
                Field::select('columns', [3 => '3 per row', 4 => '4 per row (smaller cards)'])->default(3),
                SectionFields::rows('items', [
                    Field::text('title')->required(),
                    Field::text('badge')->label('Small label on the picture')->help('Optional, for example "24 sets" or "500 ton".'),
                    Field::textarea('text', 3)->label('Text shown on hover or tap'),
                    $this->img(),
                ])->itemLabel('title')->addLabel('Add card'),
            ], 'grid'),

            Block::make('firsts', 'Slider with big names', [
                $active(),
                Field::text('title'),
                SectionFields::rows('slides', [
                    Field::text('name')->label('Project name')->required(),
                    Field::text('headline'),
                    Field::text('place'),
                    $this->img('image', 'Main photo'),
                    $this->img('left_image', 'Small photo (left)'),
                    $this->img('right_image', 'Small photo (top right)'),
                ])->collapsible()->itemLabel('name')->addLabel('Add slide'),
            ], 'star'),

            Block::make('tiles', 'Photo tiles with "+" (Businesses, CSR)', [
                $active(),
                Field::text('title'),
                Field::select('columns', [3 => '3 per row', 4 => '4 per row'])->default(4),
                SectionFields::rows('items', [
                    Field::text('title')->required(),
                    Field::textarea('text', 3)->label('Description (optional)'),
                    $this->img(),
                    Field::repeater('links', [
                        Field::text('label')->required(),
                        SectionFields::link(),
                    ])->columns(2)->defaultItems([])->addLabel('Add link'),
                ])->collapsible()->itemLabel('title')->addLabel('Add tile'),
            ], 'building'),

            Block::make('logos', 'Logo wall (clients)', [
                $active(),
                Field::text('title'),
                Field::textarea('text', 3),
                Field::images('images', 'Logos', 'pages'),
            ], 'stack'),

            Block::make('statement', 'Statement (centered paragraph)', [
                $active(),
                Field::textarea('text', 4),
                Field::text('cta_label')->label('Link text (optional)')->help('For example Current openings.'),
                Field::text('cta_url')->label('Link address')->help('For example /career'),
            ], 'chat')->columns(1),

            Block::make('contact_hero', 'Contact heading with image and links', [
                $active(),
                Field::text('title')->required(),
                $this->img('image', 'Image (right side)'),
                SectionFields::rows('links', [
                    Field::text('title')->required(),
                    Field::textarea('brief', 2),
                    Field::text('url')->label('Link')->help('For example /contact/landowners'),
                ])->itemLabel('title')->addLabel('Add link'),
            ], 'envelope'),

            Block::make('form', 'Form (from Forms in the menu)', [
                $active(),
                Field::text('title')->help('For example GET IN TOUCH or LET\'S CONNECT.'),
                Field::select('form', fn () => $this->forms())->label('Which form')->required()
                    ->help('Fields, success text and the email address are edited under Forms.'),
                Field::toggle('show_details')->label('Show hotline, sales and email next to the form'),
            ], 'clipboard'),

            Block::make('map', 'Map (Find us)', [
                $active(),
                Field::text('title')->default('FIND US'),
                Field::number('lat')->label('Latitude')->required(),
                Field::number('lng')->label('Longitude')->required(),
            ], 'map-pin')->columns(3),

            Block::make('testimonials', 'Testimonial slider (photo, name, quote)', [
                $active(),
                SectionFields::rows('items', [
                    Field::text('name')->required(),
                    $this->img('image', 'Photo (landscape, about 16:9)'),
                    $this->rich('quote', 'Quote and role'),
                ])->collapsible()->itemLabel('name')->addLabel('Add testimonial'),
            ], 'chat'),

            Block::make('grid_text', 'Photo collage with text', [
                $active(),
                Field::images('images', 'Photos (up to 4)', 'pages'),
                $this->rich('text'),
            ], 'grid'),

            Block::make('text_image', 'Text with one image', [
                $active(),
                $this->rich('text'),
                $this->img(),
                Field::toggle('image_right')->label('Image on the right')->default(true),
            ], 'copy'),

            Block::make('text_float', 'Text with two overlapping images', [
                $active(),
                $this->rich('text'),
                $this->img('image', 'Main image'),
                $this->img('floating_image', 'Floating image'),
            ], 'stack'),

            Block::make('richtext', 'Plain text page section', [
                $active(),
                $this->rich('text'),
            ], 'document'),

            Block::make('heading', 'Animated heading', [
                $active(),
                Field::textarea('text', 3)->help('One line per row. **Two stars** make words bold.'),
            ], 'bars'),

            Block::make('team', 'Team row (people come from Team Members)', [
                $active(),
                Field::text('title')->required(),
                Field::select('group', ['board' => 'Board of Directors', 'senior' => 'Senior Management Team'])->required(),
                Field::toggle('dimmed')->label('Beige background'),
            ], 'groups'),

            Block::make('full_image', 'Full width image', [
                $active(),
                Field::text('title'),
                $this->img(),
            ], 'photo'),
        ];
    }
}
