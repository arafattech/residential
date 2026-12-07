<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Filament\Support\ImageFields;
use App\Models\Icon;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('project')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make('Basics')->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('name')->required()->maxLength(160)->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state, string $operation) {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')->required()->maxLength(160)->alphaDash()->unique(ignoreRecord: true)
                            ->helperText('Web address: /projects/your-slug'),
                        Select::make('status_id')->label('Status')->relationship('status', 'name')->required()->preload(),
                        Select::make('location_id')->label('Location')->relationship('location', 'name')->required()->searchable()->preload(),
                        Select::make('project_type')->label('Project type')->required()
                            ->options(['residential' => 'Residential', 'commercial' => 'Commercial'])->default('residential'),
                        Select::make('layout')->label('Page layout')->required()->default('platinum')
                            ->options([
                                'platinum' => 'Platinum (full-screen hero, amenities slider)',
                                'residential' => 'Residential (olive hero with floating images)',
                                'commercial' => 'Commercial (hero, big text strip, video)',
                            ])
                            ->helperText('Changes how the project page looks. Fill the sections below to match.'),
                        TextInput::make('address')->maxLength(255)->columnSpanFull(),
                        TextInput::make('microsite_link')->label('Project website (optional)')->url()->maxLength(255)->columnSpanFull(),
                    ]),
                    Section::make('Map position (home page map)')->columns(2)->schema([
                        TextInput::make('lat')->label('Latitude')->numeric()->minValue(-90)->maxValue(90)->helperText('For example 23.8005. In Google Maps, right-click the place and click the numbers to copy them.'),
                        TextInput::make('lng')->label('Longitude')->numeric()->minValue(-180)->maxValue(180)->helperText('For example 90.4183. Empty = not shown on the map.'),
                    ]),
                    Section::make('Publishing')->columns(2)->schema([
                        Toggle::make('is_published')->label('Published (visible on the website)')->default(true),
                        Toggle::make('sold_out')->label('Show "Sold out" on the card'),
                                                DateTimePicker::make('published_at')->label('Publish from')->helperText('Leave empty to publish at once.'),
                        TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers come first. You can also drag rows in the project list.'),
                    ]),
                ]),

                Tab::make('Card & SEO')->schema([
                    Section::make('Project card')->description('Shown in the project list and in "Explore more projects".')->schema([
                        ImageFields::single('thumbnail', 'Card image (square works best)'),
                    ]),
                    Section::make('Search engines and sharing')->columns(1)->schema([
                        TextInput::make('seo_title')->label('Page title')->maxLength(160)
                            ->helperText('Empty = "Project name | address".'),
                        Textarea::make('seo_description')->label('Meta description')->rows(3)->maxLength(300)
                            ->helperText('Empty = first part of the "At a glance" text.'),
                        ImageFields::single('og_image', 'Social share image'),
                    ]),
                ]),

                Tab::make('Page content')->schema([
                    Builder::make('sections')
                        ->label('Sections (in page order)')
                        ->helperText('Add, remove and drag sections. Empty values are hidden on the website.')
                        ->addActionLabel('Add section')
                        ->collapsible()->collapsed()->cloneable()->blockNumbers(false)
                        ->blocks(self::blocks())
                        ->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    /** @return list<Block> */
    private static function blocks(): array
    {
        $pairs = fn (string $name, string $label, string $help) => Repeater::make($name)->label($label)->helperText($help)
            ->schema([
                TextInput::make('title')->label('Label')->required(),
                TextInput::make('subtitle')->label('Value'),
            ])->columns(2)->reorderable()->addActionLabel('Add row')->defaultItems(0)
            ->itemLabel(fn (array $state) => ($state['title'] ?? '').(filled($state['subtitle'] ?? null) ? ': '.$state['subtitle'] : ''));

        return [
            Block::make('banner')->label('Hero banner')->icon('heroicon-o-photo')->schema([
                TextInput::make('title')->helperText('Platinum layout only. Others show the project name.'),
                TextInput::make('subtitle'),
                TextInput::make('brief'),
                ImageFields::single('image', 'Hero image'),
                ImageFields::single('small_image', 'Small image (residential layout)'),
                TextInput::make('small_image_text')->label('Small image caption'),
                ImageFields::single('floating_image', 'Floating image (residential layout)'),
                TextInput::make('floating_image_text')->label('Floating image caption'),
            ])->columns(2),

            Block::make('overview')->label('At a glance')->icon('heroicon-o-list-bullet')->schema([
                TextInput::make('title')->default('At A Glance'),
                Textarea::make('text')->label('Description')->rows(4),
                ImageFields::single('image', 'Image'),
                $pairs('stats', 'Big numbers row', 'e.g. Number of Floors: G + 12. Rows with an empty value are hidden.'),
                $pairs('facts', 'Facts grid', 'e.g. Land Area: 13.3 Kathas, Facing: North-South.'),
            ]),

            Block::make('text_block')->label('Big text strip')->icon('heroicon-o-chat-bubble-bottom-center-text')->schema([
                Textarea::make('text')->rows(2)->required(),
            ]),

            Block::make('amenities')->label('Features & amenities')->icon('heroicon-o-sparkles')->schema([
                TextInput::make('title')->default('Features & Amenities'),
                TextInput::make('subtitle'),
                ImageFields::single('image', 'Side image (residential and commercial layouts)'),
                ImageFields::many('slider', 'Slider images (platinum layout)'),
                Repeater::make('items')->label('Amenities')->schema([
                    Select::make('icon')->label('Icon')->options(fn () => Icon::query()->orderBy('label')->pluck('label', 'key')->all())->searchable()->required(),
                    TextInput::make('text')->label('Text')->required(),
                ])->columns(2)->reorderable()->cloneable()->addActionLabel('Add amenity')->defaultItems(0)
                    ->itemLabel(fn (array $state) => $state['text'] ?? null),
            ]),

            Block::make('gallery')->label('Gallery')->icon('heroicon-o-squares-2x2')->schema([
                TextInput::make('title')->default('Gallery'),
                ImageFields::many('images', 'Images'),
            ]),

            Block::make('video')->label('Video')->icon('heroicon-o-play-circle')->schema([
                Repeater::make('items')->label('Videos')->schema([
                    TextInput::make('url')->label('YouTube link')->url()->required(),
                    ImageFields::single('thumbnail', 'Cover image'),
                ])->reorderable()->addActionLabel('Add video')->defaultItems(0),
                TextInput::make('button_label'),
                TextInput::make('button_url')->label('Button link')->url(),
            ]),

            Block::make('vr')->label('VR tour')->icon('heroicon-o-cube')->schema([
                TextInput::make('title'),
                ImageFields::single('image', 'Image'),
                TextInput::make('button_label'),
                TextInput::make('button_url')->label('Button link')->url(),
            ])->columns(2),

            Block::make('location')->label('Project location')->icon('heroicon-o-map-pin')->schema([
                TextInput::make('title')->default('Project Location'),
                TextInput::make('subtitle'),
                TextInput::make('name')->label('Pin label (project name)'),
                ImageFields::single('image', 'Area outline map image'),
                TextInput::make('button_label')->default('View on Map'),
                TextInput::make('button_url')->label('Google Maps link')->url(),
            ])->columns(2),

            Block::make('contact_form')->label('"Interested?" form')->icon('heroicon-o-envelope')->schema([
                TextInput::make('title')->default('Interested?'),
                TextInput::make('subtitle')->default('Get In Touch'),
            ])->columns(2),
        ];
    }
}
