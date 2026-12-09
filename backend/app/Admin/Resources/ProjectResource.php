<?php

namespace App\Admin\Resources;

use App\Admin\Form\Block;
use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Admin\Table\Filter;
use App\Models\Icon;
use App\Models\Location;
use App\Models\Project;
use App\Models\ProjectStatus;

/**
 * Projects. The page of a project is built from "sections" (App\Support\ProjectSections::TYPES), stored as [{id, type, data}].
 */
class ProjectResource extends Resource
{
    protected string $model = Project::class;

    protected string $icon = 'building';

    protected string $group = 'Website';

    protected int $sort = 20;

    protected ?string $reorderColumn = 'sort_order';

    /** @var array<string, string>|null icon key => label, read once per form */
    private ?array $icons = null;

    public function columns(): array
    {
        return [
            Column::text('name')->searchable()->sortable(),
            Column::badge('status.name')->label('Status')->sortable(),
            Column::text('location.name')->label('Location')->sortable(),
            Column::text('address')->searchable()->limit(40),
            Column::badge('project_type')->label('Type'),
            Column::text('layout')->toggleable(hiddenByDefault: true),
            Column::text('land_area')->toggleable(),
            Column::text('number_of_stories')->label('Floors')->toggleable(),
            Column::text('architect')->toggleable(hiddenByDefault: true),
            Column::toggle('is_published')->label('Published'),
            Column::text('slug')->searchable()->toggleable(hiddenByDefault: true),
            Column::text('sort_order')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('published_at')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::relation('status', 'status_id', ProjectStatus::class),
            Filter::relation('location', 'location_id', Location::class),
            Filter::select('project_type', ['residential' => 'Residential', 'commercial' => 'Commercial']),
        ];
    }

    public function fields(): array
    {
        return [
            Field::tabs('project', [
                Field::tab('Basics', [
                    Field::section(null, [
                        Field::text('name')->required()->max(160)->slugTarget(),
                        Field::slug(160, 'Web address: /projects/your-slug. If you change it later the old address is redirected automatically.'),
                        Field::select('status_id')->label('Status')->relation(ProjectStatus::class)->required(),
                        Field::select('location_id')->label('Location')->relation(Location::class)->required(),
                        Field::select('project_type', ['residential' => 'Residential', 'commercial' => 'Commercial'])
                            ->label('Project type')->required()->default('residential'),
                        Field::select('layout', [
                            'platinum' => 'Platinum (full-screen hero, amenities slider)',
                            'residential' => 'Residential (olive hero with floating images)',
                            'commercial' => 'Commercial (hero, big text strip, video)',
                        ])->label('Page layout')->required()->default('platinum')
                            ->help('Changes how the project page looks. Fill the sections below to match.'),
                        Field::text('address')->max(255)->full(),
                        Field::url('microsite_link')->label('Project website (optional)')->max(255)->full(),
                    ])->columns(2),

                    Field::section('Map position (home page map)', [
                        Field::number('lat')->label('Latitude')->range(-90, 90)
                            ->help('For example 23.8005. In Google Maps, right-click the place and click the numbers to copy them.'),
                        Field::number('lng')->label('Longitude')->range(-180, 180)
                            ->help('For example 90.4183. Empty = not shown on the map.'),
                    ])->columns(2),

                    Field::section('Publishing', [
                        Field::toggle('is_published')->label('Published (visible on the website)')->default(true),
                        Field::toggle('sold_out')->label('Show "Sold out" on the card'),
                        Field::datetime('published_at')->label('Publish from')->help('Leave empty to publish at once.'),
                        Field::number('sort_order')->default(0)->help('Lower numbers come first. You can also drag rows in the project list.'),
                    ])->columns(2),
                ]),

                Field::tab('Card & SEO', [
                    Field::section('Project card', [
                        Field::image('thumbnail', 'Card image (square works best)'),
                    ])->description('Shown in the project list and in "Explore more projects".'),

                    Field::section('Search engines and sharing', [
                        // a new project starts with text made from its name and address (the person can change it)
                        Field::text('seo_title')->label('Page title')->max(160)->autoFill('{name} | {address}')
                            ->help('Made from the name and address when you add a project; change it any time. Empty = "Project name | address".'),
                        Field::textarea('seo_description', 3)->label('Meta description')->max(300)->autoFill('{name} at {address}.')
                            ->help('Made from the name and address when you add a project; change it any time. Empty = first part of the "At a glance" text.'),
                        Field::image('og_image', 'Social share image'),
                    ])->columns(1),
                ]),

                Field::tab('Page content', [
                    Field::builder('sections', $this->blocks())
                        ->label('Sections (in page order)')
                        ->help('Add, remove and drag sections. Empty values are hidden on the website.')
                        ->addLabel('Add section')
                        // a new project starts with a hero and an "at a glance" section, so its page is never empty
                        ->defaultItems(fn (string $operation) => $operation === 'create' ? [
                            ['type' => 'banner', 'data' => []],
                            ['type' => 'overview', 'data' => ['title' => 'At A Glance']],
                        ] : [])
                        ->collapsed()->cloneable(),
                ]),
            ]),
        ];
    }

    /** @return array<string, string> */
    private function icons(): array
    {
        return $this->icons ??= Icon::query()->orderBy('label')->pluck('label', 'key')->all();
    }

    /** A list of "label: value" rows (the numbers row and the facts grid of "At a glance"). */
    private function pairs(string $name, string $label, string $help): Field
    {
        return Field::repeater($name, [
            Field::text('title')->label('Label')->required(),
            Field::text('subtitle')->label('Value'),
        ])->label($label)->help($help)->columns(2)->addLabel('Add row')->itemLabel('title', 'subtitle');
    }

    /** @return list<Block> */
    private function blocks(): array
    {
        return [
            Block::make('banner', 'Hero banner', [
                Field::text('title')->help('Platinum layout only. Others show the project name.'),
                Field::text('subtitle'),
                Field::text('brief'),
                Field::image('image', 'Hero image'),
                Field::image('small_image', 'Small image (residential layout)'),
                Field::text('small_image_text')->label('Small image caption'),
                Field::image('floating_image', 'Floating image (residential layout)'),
                Field::text('floating_image_text')->label('Floating image caption'),
            ], 'photo')->columns(2),

            Block::make('overview', 'At a glance', [
                Field::text('title')->default('At A Glance'),
                Field::textarea('text', 4)->label('Description'),
                Field::image('image', 'Image'),
                $this->pairs('stats', 'Big numbers row', 'e.g. Number of Floors: G + 12. Rows with an empty value are hidden.'),
                $this->pairs('facts', 'Facts grid', 'e.g. Land Area: 13.3 Kathas, Facing: North-South.'),
            ], 'list'),

            Block::make('text_block', 'Big text strip', [
                Field::textarea('text', 2)->required(),
            ], 'chat'),

            Block::make('amenities', 'Features & amenities', [
                Field::text('title')->default('Features & Amenities'),
                Field::text('subtitle'),
                Field::image('image', 'Side image (residential and commercial layouts)'),
                Field::images('slider', 'Slider images (platinum layout)'),
                Field::repeater('items', [
                    Field::select('icon', fn () => $this->icons())->label('Icon')->required(),
                    Field::text('text')->label('Text')->required(),
                ])->label('Amenities')->columns(2)->cloneable()->addLabel('Add amenity')->itemLabel('text'),
            ], 'star'),

            Block::make('gallery', 'Gallery', [
                Field::text('title')->default('Gallery'),
                Field::images('images', 'Images'),
            ], 'grid'),

            Block::make('video', 'Video', [
                Field::repeater('items', [
                    Field::url('url')->label('YouTube link')->required(),
                    Field::image('thumbnail', 'Cover image'),
                ])->label('Videos')->addLabel('Add video'),
                Field::text('button_label'),
                Field::url('button_url')->label('Button link'),
            ], 'play'),

            Block::make('vr', 'VR tour', [
                Field::text('title'),
                Field::image('image', 'Image'),
                Field::text('button_label'),
                Field::url('button_url')->label('Button link'),
            ], 'cube')->columns(2),

            Block::make('location', 'Project location', [
                Field::text('title')->default('Project Location'),
                Field::text('subtitle'),
                Field::text('name')->label('Pin label (project name)'),
                Field::image('image', 'Area outline map image'),
                Field::text('button_label')->default('View on Map'),
                Field::url('button_url')->label('Google Maps link'),
            ], 'map-pin')->columns(2),

            Block::make('contact_form', '"Interested?" form', [
                Field::text('title')->default('Interested?'),
                Field::text('subtitle')->default('Get In Touch'),
            ], 'envelope')->columns(2),
        ];
    }
}
