<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Support\ImageFields;
use App\Models\Project;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Enums\Width;

/** Home page content: add, remove, reorder and edit the sections of the home page. */
class HomeBlocksForm
{
    public static function builder(): Builder
    {
        return Builder::make('blocks')
            ->label('Home page sections (in page order)')
            ->helperText('Drag to reorder. To hide a section, open it and switch on "Inactive" (its content is kept). Each section can be on the page only once: "Add section" shows up only after you delete one.')
            ->addActionLabel('Add section')
            ->blockPickerColumns(['default' => 1, 'md' => 2])
            ->blockPickerWidth(Width::FourExtraLarge)
            ->addable(fn (?array $state): bool => count($state ?? []) < 8) // all 8 sections are already there, nothing left to add
            ->collapsible()->collapsed()->cloneable()->blockNumbers(false)
            ->blocks(self::blocks())
            ->columnSpanFull();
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
        return [
            Block::make('hero')->label('Hero slider')->icon('heroicon-o-photo')->maxItems(1)->schema([
                self::active(),
                TextInput::make('title')->label('Headline')->helperText('The big thin text, for example "setting standards".'),
                Repeater::make('slides')->label('Slides (in order)')->schema([
                    ImageFields::single('image', 'Image', 'home')->required(),
                ])->reorderable()->collapsible()->addActionLabel('Add slide')->grid(3),
            ]),

            Block::make('intro')->label('Intro, scrolling words and video')->icon('heroicon-o-document-text')->maxItems(1)->schema([
                self::active(),
                Textarea::make('text')->label('Paragraph')->rows(4),
                ImageFields::single('image', 'Small image (bottom left)', 'home'),
                Repeater::make('marquee')->label('Scrolling words')->simple(TextInput::make('word')->required())->addActionLabel('Add word')->reorderable(),
                ImageFields::video('video_file', 'Video'),
                TextInput::make('vimeo_id')->label('Vimeo ID (used if no video file)')->maxLength(20),
            ]),

            Block::make('featured_projects')->label('Featured projects')->icon('heroicon-o-star')->maxItems(1)->schema([
                self::active(),
                TextInput::make('title')->default('Featured Projects'),
                Repeater::make('items')->label('Projects (in order)')->schema([
                    Select::make('project')->label('Project')->required()->searchable()
                        ->options(fn () => Project::published()->orderBy('name')->pluck('name', 'slug')->all()),
                    ImageFields::single('background_image', 'Background image (empty = project hero image)', 'home'),
                    ImageFields::single('mobile_image', 'Phone background image', 'home'),
                    ImageFields::video('video_file', 'Small video (bottom right)'),
                    ImageFields::single('video_poster', 'Small video cover image', 'home'),
                ])->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['project'] ?? null)->addActionLabel('Add project'),
            ]),

            Block::make('stats')->label('Numbers (count-up)')->icon('heroicon-o-chart-bar')->maxItems(1)->schema([
                self::active(),
                Textarea::make('heading')->rows(4)->helperText('One line per row. Put **two stars** around words to make them bold.'),
                ImageFields::single('image', 'Building image (centre)', 'home'),
                Repeater::make('items')->label('Numbers')->schema([
                    TextInput::make('label')->required(),
                    TextInput::make('value')->numeric()->required(),
                    TextInput::make('prefix')->maxLength(10),
                    TextInput::make('suffix')->maxLength(10)->helperText('For example M+ or +'),
                ])->columns(4)->reorderable()->itemLabel(fn (array $state) => $state['label'] ?? null)->addActionLabel('Add number'),
            ]),

            Block::make('projects_map')->label('Projects map')->icon('heroicon-o-map-pin')->maxItems(1)->schema([
                self::active(),
                TextInput::make('title')->default('Projects'),
                \Filament\Forms\Components\Placeholder::make('note')->label('')->content('Pins come from each project\'s map position (Project > Basics).'),
            ]),

            Block::make('explore')->label('Explore panels')->icon('heroicon-o-film')->maxItems(1)->schema([
                self::active(),
                TextInput::make('title')->default('Explore'),
                Repeater::make('items')->label('Panels (in order)')->schema([
                    TextInput::make('title')->required(),
                    TextInput::make('url')->label('Link')->helperText('Site path like /projects/magnus or a full https:// address. Empty = no link.'),
                    ImageFields::single('image', 'Image / video cover', 'home'),
                    ImageFields::video('video_file', 'Video'),
                    TextInput::make('vimeo_id')->label('Vimeo ID (used if no video file)')->maxLength(20),
                ])->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('Add panel'),
            ]),

            Block::make('businesses')->label('Businesses')->icon('heroicon-o-building-storefront')->maxItems(1)->schema([
                self::active(),
                TextInput::make('title')->default('Businesses'),
                Repeater::make('items')->label('Categories (in order)')->schema([
                    TextInput::make('name')->required(),
                    ImageFields::single('image', 'Image', 'home'),
                    Repeater::make('companies')->schema([
                        TextInput::make('label')->required(),
                        TextInput::make('url')->label('Link')->url(),
                    ])->columns(2)->addActionLabel('Add company')->defaultItems(0),
                ])->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['name'] ?? null)->addActionLabel('Add category'),
            ]),

            Block::make('connect')->label("Let's Connect")->icon('heroicon-o-hand-raised')->maxItems(1)->schema([
                self::active(),
                TextInput::make('title')->default("Let's Connect"),
                ImageFields::single('image', 'Image', 'home'),
                Repeater::make('links')->schema([
                    TextInput::make('title')->required(),
                    Textarea::make('brief')->rows(2),
                    TextInput::make('url')->label('Link')->helperText('Site path like /contact/clients'),
                ])->reorderable()->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('Add link'),
            ]),
        ];
    }
}
