<?php

namespace App\Admin\Resources\Pages;

use App\Admin\Form\Block;
use App\Admin\Form\Field;
use App\Models\Project;

/**
 * Home page content: add, remove, reorder and edit the sections of the home page.
 * Types (same as App\Support\HomeBlocks::TYPES): hero, intro, featured_projects, stats, projects_map, explore, businesses, connect.
 */
class HomeBlocksForm
{
    /** @var array<string, string>|null slug => name, read once per form */
    private ?array $projects = null;

    public function builder(): Field
    {
        return Field::builder('blocks', $this->blocks())
            ->label('Home page sections (in page order)')
            ->help('Drag to reorder. To hide a section, open it and switch on "Hide this section on the website" (its content is kept). Each section can be on the page only once: a section that is already there cannot be added again until you delete it.')
            ->addLabel('Add section')
            ->collapsed()->cloneable();
    }

    /** @return array<string, string> */
    private function projects(): array
    {
        return $this->projects ??= Project::published()->orderBy('name')->pluck('name', 'slug')->all();
    }

    /** @return list<Block> */
    private function blocks(): array
    {
        return [
            Block::make('hero', 'Hero slider', [
                SectionFields::inactive(),
                Field::text('title')->label('Headline')->help('The big thin text, for example "setting standards".'),
                SectionFields::rows('slides', [
                    Field::image('image', 'Image', 'home')->required(),
                ])->label('Slides (in order)')->collapsible()->addLabel('Add slide')->grid(3),
            ], 'photo')->maxItems(1),

            Block::make('intro', 'Intro, scrolling words and video', [
                SectionFields::inactive(),
                Field::textarea('text', 4)->label('Paragraph'),
                Field::image('image', 'Small image (bottom left)', 'home'),
                Field::wordList('marquee', 'Word')->label('Scrolling words')->addLabel('Add word')->defaultItems([[]]),
                SectionFields::video('video_file', 'Video'),
                Field::text('vimeo_id')->label('Vimeo ID (used if no video file)')->max(20),
            ], 'document')->maxItems(1),

            Block::make('featured_projects', 'Featured projects', [
                SectionFields::inactive(),
                Field::text('title')->default('Featured Projects'),
                SectionFields::rows('items', [
                    Field::select('project', fn () => $this->projects())->label('Project')->required(),
                    Field::image('background_image', 'Background image (empty = project hero image)', 'home'),
                    Field::image('mobile_image', 'Phone background image', 'home'),
                    SectionFields::video('video_file', 'Small video (bottom right)'),
                    Field::image('video_poster', 'Small video cover image', 'home'),
                ])->label('Projects (in order)')->collapsible()->itemLabel('project')->addLabel('Add project'),
            ], 'star')->maxItems(1),

            Block::make('stats', 'Numbers (count-up)', [
                SectionFields::inactive(),
                Field::textarea('heading', 4)->help('One line per row. Put **two stars** around words to make them bold.'),
                Field::image('image', 'Building image (centre)', 'home'),
                SectionFields::rows('items', [
                    Field::text('label')->required(),
                    Field::number('value')->required(),
                    Field::text('prefix')->max(10),
                    Field::text('suffix')->max(10)->help('For example M+ or +'),
                ])->label('Numbers')->columns(4)->itemLabel('label')->addLabel('Add number'),
            ], 'trend-up')->maxItems(1),

            Block::make('projects_map', 'Projects map', [
                SectionFields::inactive(),
                // the old form showed this as a separate note; a note inside a block cannot be refreshed by the server, so it is the help text
                Field::text('title')->default('Projects')->help('Pins come from each project\'s map position (Project > Basics).'),
            ], 'map-pin')->maxItems(1),

            Block::make('explore', 'Explore panels', [
                SectionFields::inactive(),
                Field::text('title')->default('Explore'),
                SectionFields::rows('items', [
                    Field::text('title')->required(),
                    Field::text('url')->label('Link')->help('Site path like /projects/magnus or a full https:// address. Empty = no link.'),
                    Field::image('image', 'Image / video cover', 'home'),
                    SectionFields::video('video_file', 'Video'),
                    Field::text('vimeo_id')->label('Vimeo ID (used if no video file)')->max(20),
                ])->label('Panels (in order)')->collapsible()->itemLabel('title')->addLabel('Add panel'),
            ], 'play')->maxItems(1),

            Block::make('businesses', 'Businesses', [
                SectionFields::inactive(),
                Field::text('title')->default('Businesses'),
                SectionFields::rows('items', [
                    Field::text('name')->required(),
                    Field::image('image', 'Image', 'home'),
                    Field::repeater('companies', [
                        Field::text('label')->required(),
                        SectionFields::link(),
                    ])->columns(2)->addLabel('Add company')->defaultItems([]),
                ])->label('Categories (in order)')->collapsible()->itemLabel('name')->addLabel('Add category'),
            ], 'building')->maxItems(1),

            Block::make('connect', "Let's Connect", [
                SectionFields::inactive(),
                Field::text('title')->default("Let's Connect"),
                Field::image('image', 'Image', 'home'),
                SectionFields::rows('links', [
                    Field::text('title')->required(),
                    Field::textarea('brief', 2),
                    Field::text('url')->label('Link')->help('Site path like /contact/clients'),
                ])->itemLabel('title')->addLabel('Add link'),
            ], 'chat')->maxItems(1),
        ];
    }
}
