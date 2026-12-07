<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Support\ImageFields;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Enums\Width;

/** Content sections of ordinary pages (About, EHS, CSR ...): add, remove, reorder and edit. */
class CmsBlocksForm
{
    public static function builder(): Builder
    {
        return Builder::make('blocks')
            ->label('Page sections (in page order)')
            ->helperText('Drag to reorder. Delete a section to remove it from the page.')
            ->addActionLabel('Add section')
            // the picker that opens on "Add section": wide, in columns, so all section types are readable at a glance
            ->blockPickerColumns(['default' => 1, 'md' => 2, 'xl' => 3])
            ->blockPickerWidth(Width::SixExtraLarge)
            ->collapsible()->collapsed()->cloneable()->blockNumbers(false)
            ->blocks(self::blocks())
            ->columnSpanFull();
    }

    private static function rich(string $name, string $label = 'Text'): RichEditor
    {
        return RichEditor::make($name)->label($label)
            ->toolbarButtons(['bold', 'italic', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])->columnSpanFull();
    }

    /** Every section can be switched off without deleting it. Stored as "is_hidden" so older sections (without the key) stay visible. */
    private static function active(): Toggle
    {
        return Toggle::make('is_hidden')->label('Inactive (hide this section on the website)')->default(false)
            ->helperText('Switch on to hide the section. Its content is kept, switch off again to show it.');
    }

    /** @return list<Block> */
    private static function blocks(): array
    {
        $img = fn (string $name = 'image', string $label = 'Image') => ImageFields::single($name, $label, 'pages');

        return [
            Block::make('banner')->label('Banner (title over a big image)')->icon('heroicon-o-photo')->schema([
                self::active(),
                TextInput::make('title')->required(),
                $img('image', 'Banner image'),
            ]),
            Block::make('story')->label('Story (heading, image, long text with READ MORE)')->icon('heroicon-o-book-open')->schema([
                self::active(),
                TextInput::make('title')->helperText('Big heading on the left, for example Foundation.'),
                $img(),
                self::rich('text'),
            ]),
            Block::make('columns')->label('Two text columns')->icon('heroicon-o-view-columns')->schema([
                self::active(),
                TextInput::make('title'),
                self::rich('left', 'Left column'),
                self::rich('right', 'Right column'),
            ]),
            Block::make('logo_rationale')->label('Image with text (logo rationale)')->icon('heroicon-o-sparkles')->schema([
                self::active(),
                $img(),
                self::rich('text'),
            ]),
            Block::make('vision_mission')->label('Vision and Mission cards')->icon('heroicon-o-eye')->schema([
                self::active(),
                Repeater::make('items')->schema([
                    TextInput::make('title')->required(),
                    Textarea::make('text')->rows(3),
                    $img(),
                ])->reorderable()->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('Add card'),
            ]),
            Block::make('values')->label('Values (image and expandable list)')->icon('heroicon-o-list-bullet')->schema([
                self::active(),
                TextInput::make('title'),
                $img(),
                self::rich('text', 'Text under the image'),
                Repeater::make('items')->schema([
                    TextInput::make('title')->required(),
                    Textarea::make('text')->rows(2),
                ])->reorderable()->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('Add value'),
            ]),
            Block::make('intro')->label('Centered heading and paragraph')->icon('heroicon-o-bars-3-bottom-left')->schema([
                self::active(),
                TextInput::make('title'),
                self::rich('text'),
            ]),
            Block::make('cards')->label('Cards (image, title, text)')->icon('heroicon-o-squares-2x2')->schema([
                self::active(),
                Repeater::make('items')->schema([
                    TextInput::make('title')->required(),
                    Textarea::make('text')->rows(3),
                    $img(),
                ])->reorderable()->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('Add card'),
            ]),
            Block::make('firsts')->label('Slider with big names (Firsts of Shanta)')->icon('heroicon-o-trophy')->schema([
                self::active(),
                TextInput::make('title'),
                Repeater::make('slides')->schema([
                    TextInput::make('name')->label('Project name')->required(),
                    TextInput::make('headline'),
                    TextInput::make('place'),
                    $img('image', 'Main photo'),
                    $img('left_image', 'Small photo (left)'),
                    $img('right_image', 'Small photo (top right)'),
                ])->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['name'] ?? null)->addActionLabel('Add slide'),
            ]),
            Block::make('tiles')->label('Photo tiles with "+" (Businesses, CSR)')->icon('heroicon-o-building-storefront')->schema([
                self::active(),
                TextInput::make('title'),
                Select::make('columns')->options([3 => '3 per row', 4 => '4 per row'])->default(4),
                Repeater::make('items')->schema([
                    TextInput::make('title')->required(),
                    Textarea::make('text')->label('Description (optional)')->rows(3),
                    $img(),
                    Repeater::make('links')->schema([
                        TextInput::make('label')->required(),
                        TextInput::make('url')->label('Link')->url(),
                    ])->columns(2)->defaultItems(0)->addActionLabel('Add link'),
                ])->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('Add tile'),
            ]),
            Block::make('logos')->label('Logo wall (clients)')->icon('heroicon-o-identification')->schema([
                self::active(),
                TextInput::make('title'),
                Textarea::make('text')->rows(3),
                ImageFields::many('images', 'Logos', 'pages'),
            ]),
            Block::make('statement')->label('Statement (centered paragraph)')->icon('heroicon-o-chat-bubble-bottom-center-text')->schema([
                self::active(),
                Textarea::make('text')->rows(4),
                TextInput::make('cta_label')->label('Link text (optional)')->helperText('For example Current openings.'),
                TextInput::make('cta_url')->label('Link address')->helperText('For example /career'),
            ])->columns(1),
            Block::make('contact_hero')->label('Contact heading with image and links')->icon('heroicon-o-envelope-open')->schema([
                self::active(),
                TextInput::make('title')->required(),
                $img('image', 'Image (right side)'),
                Repeater::make('links')->schema([
                    TextInput::make('title')->required(),
                    Textarea::make('brief')->rows(2),
                    TextInput::make('url')->label('Link')->helperText('For example /contact/landowners'),
                ])->reorderable()->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('Add link'),
            ]),
            Block::make('form')->label('Form (from Forms in the menu)')->icon('heroicon-o-clipboard-document-list')->schema([
                self::active(),
                TextInput::make('title')->helperText('For example GET IN TOUCH or LET\'S CONNECT.'),
                Select::make('form')->label('Which form')->required()->options(fn () => \App\Models\ContactForm::query()->orderBy('name')->pluck('name', 'key')->all())
                    ->helperText('Fields, success text and the email address are edited under Forms.'),
                Toggle::make('show_details')->label('Show hotline, sales and email next to the form'),
            ]),
            Block::make('map')->label('Map (Find us)')->icon('heroicon-o-map-pin')->schema([
                self::active(),
                TextInput::make('title')->default('FIND US'),
                TextInput::make('lat')->numeric()->label('Latitude')->required(),
                TextInput::make('lng')->numeric()->label('Longitude')->required(),
            ])->columns(3),
            Block::make('testimonials')->label('Testimonial slider (photo, name, quote)')->icon('heroicon-o-chat-bubble-left-right')->schema([
                self::active(),
                Repeater::make('items')->schema([
                    TextInput::make('name')->required(),
                    $img('image', 'Photo (landscape, about 16:9)'),
                    self::rich('quote', 'Quote and role'),
                ])->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['name'] ?? null)->addActionLabel('Add testimonial'),
            ]),
            Block::make('grid_text')->label('Photo collage with text')->icon('heroicon-o-rectangle-group')->schema([
                self::active(),
                ImageFields::many('images', 'Photos (up to 4)', 'pages'),
                self::rich('text'),
            ]),
            Block::make('text_image')->label('Text with one image')->icon('heroicon-o-document-duplicate')->schema([
                self::active(),
                self::rich('text'),
                $img(),
                Toggle::make('image_right')->label('Image on the right')->default(true),
            ]),
            Block::make('text_float')->label('Text with two overlapping images')->icon('heroicon-o-square-2-stack')->schema([
                self::active(),
                self::rich('text'),
                $img('image', 'Main image'),
                $img('floating_image', 'Floating image'),
            ]),
            Block::make('richtext')->label('Plain text page section')->icon('heroicon-o-document-text')->schema([
                self::active(),
                self::rich('text'),
            ]),
            Block::make('heading')->label('Animated heading')->icon('heroicon-o-megaphone')->schema([
                self::active(),
                Textarea::make('text')->rows(3)->helperText('One line per row. **Two stars** make words bold.'),
            ]),
            Block::make('team')->label('Team row (people come from Team Members)')->icon('heroicon-o-user-group')->schema([
                self::active(),
                TextInput::make('title')->required(),
                Select::make('group')->options(['board' => 'Board of Directors', 'senior' => 'Senior Management Team'])->required(),
                Toggle::make('dimmed')->label('Beige background'),
            ]),
            Block::make('full_image')->label('Full width image')->icon('heroicon-o-photo')->schema([
                self::active(),
                TextInput::make('title'),
                $img(),
            ]),
        ];
    }
}
