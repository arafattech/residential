<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Admin\Table\Filter;
use App\Models\NewsPost;

/** News, events and blog posts (the "News & Events" part of the website). */
class NewsPostResource extends Resource
{
    protected string $model = NewsPost::class;

    protected ?string $navLabel = 'News & Events';

    protected string $icon = 'newspaper';

    protected string $group = 'Website';

    protected int $sort = 30;

    protected string $defaultSort = 'published_at';

    public function columns(): array
    {
        return [
            Column::image('header_image.path')->label(''),
            Column::text('title')->searchable()->limit(70),
            Column::badge('kind')->label('Type')->sortable(),
            Column::date('published_at')->label('Date')->sortable(),
            Column::toggle('is_published')->label('Published'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('kind', ['news' => 'News', 'event' => 'Event', 'blog' => 'Blog'])->label('Type'),
        ];
    }

    public function fields(): array
    {
        return [
            Field::section('Post', [
                Field::text('title')->required()->max(500)->full()->slugTarget(),
                Field::slug(190, 'Web address: /news-events/your-slug. If you change it later the old address is redirected automatically.'),
                Field::select('kind', ['news' => 'News', 'event' => 'Event', 'blog' => 'Blog (not in the News & Events list)'])
                    ->label('Type')->required()->default('news'),
                Field::datetime('published_at')->label('Date shown on the post')->default(fn () => now()->format('Y-m-d\TH:i'))
                    ->help('Newest first in the list. A future date hides the post until then.'),
                Field::toggle('is_published')->label('Published')->default(true),
            ])->columns(2),

            Field::section('Cover image and text', [
                Field::image('header_image', 'Cover image (landscape works best)', 'news'),
                Field::rich('body', ['bold', 'italic', 'h2', 'h3', 'link', 'blockquote', 'bulletList', 'orderedList', 'undo', 'redo'])->label('Text'),
                // one key of `extras`: the other keys of that column stay as they are
                Field::images('extras.gallery', 'More photos (shown as a slider under the text)', 'news'),
            ]),

            Field::section('Search engines and sharing', [
                Field::text('seo_title')->label('Page title')->max(160)->help('Empty = the post title.'),
                Field::textarea('seo_description', 3)->label('Meta description')->max(300)->help('Empty = the first part of the text.'),
                Field::image('og_image', 'Social share image', 'news'),
            ])->collapsed(),
        ];
    }
}
