<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Resources\Pages\CmsBlocksForm;
use App\Admin\Resources\Pages\HomeBlocksForm;
use App\Admin\Table\Column;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * The pages of the website (home, about, projects index ...). Editors change what is on them, but never add or
 * remove a page: those are made by the developer, so there is no "New page" and no delete.
 *
 * What the edit form shows depends on the type of the page (it never changes after the page exists).
 */
class PageResource extends Resource
{
    protected string $model = Page::class;

    protected string $icon = 'document';

    protected string $group = 'Website';

    protected int $sort = 56; // right below Menu (55) in the Website group

    protected string $defaultDirection = 'asc';

    protected bool $creatable = false;

    protected bool $deletable = false;

    public function columns(): array
    {
        $off = null; // the menu is asked once for the whole list, not once per row
        $state = function (Page $page) use (&$off) {
            return $page->websiteState($off ??= MenuItem::offPaths());
        };

        return [
            Column::text('title')->searchable()->sortable(),
            Column::text('slug')->searchable(),
            Column::badge('type'),
            Column::text('seo_title')->searchable()->toggleable(),
            Column::toggle('is_published')->label('Published'),
            Column::badge('on_website')->label('On website')
                ->state(fn (Page $page) => $state($page)[0])
                ->color(fn ($value, Page $page) => $state($page)[1])
                ->tooltip(fn (Page $page) => $state($page)[2]),
            Column::dateTime('published_at')->sortable(),
            Column::dateTime('created_at')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('updated_at')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function fields(): array
    {
        $type = fn (string ...$types) => fn (?Model $page) => in_array($page?->type, $types, true);

        return [
            Field::section('Page', [
                Field::text('title')->required()->max(255)->slugTarget(),
                Field::slug(190, 'Web address of the page. Changing it later breaks existing links.'),
                Field::toggle('is_published')->label('Published')->default(true)
                    ->help('Off: the address answers “not found”. It does too while the page\'s item in Menu is switched off.'),
                Field::text('type')->readonly(),
            ])->columns(2),

            // the header keys are written one by one into `data`, so the other (imported) keys of `data` stay as they are
            Field::section('Header', [
                Field::text('data.header_title')->label('Heading')->max(160),
                Field::image('data.header_image', 'Header image', 'pages'),
            ])->columns(2)->visible($type('projects_index')),

            Field::section('Header', [
                Field::text('data.subtitle')->label('Line on the right of the heading')->max(120)->help('For example Stay updated with us.'),
            ])->visible($type('news_index')),

            Field::section('Content', [(new HomeBlocksForm)->builder()])->visible($type('home')),

            // pages whose blocks are still in the imported shape are not edited here
            Field::section('Content', [(new CmsBlocksForm)->builder()])
                ->visible(fn (?Model $page) => in_array($page?->type, ['basic', 'team_index', 'jobs_index'], true) && $this->isCanonical($page->blocks)),

            Field::section('SEO', [
                Field::text('seo_title')->max(70)->help('Browser tab and search result title.'),
                Field::textarea('seo_description', 3)->max(200),
                Field::image('og_image', 'Share image', 'seo'),
            ])->columns(1)->collapsed(),
        ];
    }

    /**
     * Same as the old save hook: an empty header field is not written, so its stored value stays.
     * (The old form dropped every null value of `data` before it merged the form into the stored keys.)
     */
    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        return array_filter($data, fn ($value, $key) => ! (str_starts_with($key, 'data.') && $value === null), ARRAY_FILTER_USE_BOTH);
    }

    /** Blocks in the shape the admin and the API use: [{id, type, data}]. */
    private function isCanonical(mixed $blocks): bool
    {
        if (! is_array($blocks) || $blocks === []) {
            return false;
        }
        $first = reset($blocks);

        return is_array($first) && isset($first['type']) && (isset($first['data']) || array_key_exists('data', $first));
    }
}
