<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\Icon;
use Illuminate\Support\HtmlString;

/**
 * Amenity icons (inline SVG) that projects refer to by key. The SVG is cleaned by the Icon model every time it is
 * saved (scripts and event handlers are dropped), so pasted or uploaded code is safe to show on the website.
 */
class IconResource extends Resource
{
    protected string $model = Icon::class;

    protected string $icon = 'grid';

    protected string $group = 'Website';

    protected int $sort = 70;

    protected string $defaultSort = 'label';

    protected string $defaultDirection = 'asc';

    public function columns(): array
    {
        return [
            Column::html('svg', fn ($svg) => $svg ? '<div style="width:34px;height:34px;color:#111">'.$this->fitted($svg).'</div>' : '—')
                ->label('Icon')->width('64px'),
            Column::text('label')->searchable()->sortable(),
            Column::text('key')->searchable(),
            Column::dateTime('created_at')->label('Created')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('updated_at')->label('Updated')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function fields(): array
    {
        return [
            Field::text('label')->required()->max(120)->help('Shown when picking an amenity.'),
            Field::text('key')->required()->alphaDash()->unique()->max(120)
                ->help('Internal name, for example custom-pool. Projects refer to the icon by this name, so do not change it for icons already in use.'),

            // The browser reads the chosen .svg file and puts its code into the box below. Nothing is uploaded or stored.
            Field::fileReader('svg_file', 'svg')->label('Upload an SVG file')->full()->set('accept', '.svg,image/svg+xml')->set('maxKb', 200)
                ->help('Choose the .svg file from your computer (up to 200 KB). The code is filled in below by itself. Single-colour line icons look best.'),
            // 200 KB was the limit of the uploaded file in the old admin; the code itself is what is checked here
            Field::textarea('svg', 8)->label('SVG code')->full()->required()->max(204800)
                ->rule(function (string $attribute, mixed $value, \Closure $fail) {
                    if (! preg_match('/<svg\b.*<\/svg>/is', (string) $value)) {
                        $fail('This is not SVG code. Upload an .svg file above, or paste the code that starts with <svg and ends with </svg>.');
                    }
                })
                ->help('Filled in automatically when you upload a file. You can also paste the code here by hand.'),

            Field::preview('preview', 'svg', function (array $state) {
                $svg = (string) ($state['svg'] ?? '');

                return new HtmlString(preg_match('/<svg\b/i', $svg)
                    ? '<div style="width:56px;height:56px;padding:8px;border:1px solid rgba(128,128,128,.4);border-radius:8px;color:#111;background:#fff">'.$this->fitted($svg).'</div>'
                    : '<span style="font-size:.85rem;opacity:.6">The icon preview shows here.</span>');
            })->full(),
        ];
    }

    /** The cleaned SVG, made to fill the box it sits in. */
    private function fitted(string $svg): string
    {
        return preg_replace('/<svg\b/i', '<svg style="width:100%;height:100%"', (string) Icon::clean($svg), 1);
    }
}
