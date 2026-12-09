<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Form\Schema;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\Slide;
use App\Models\Slider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * A slider and its slides. The slides are rows of their own table (slides), edited as a repeater inside the slider form:
 * the form shows them in their saved order, and saving writes the list back (rows kept by id, new ones created,
 * removed ones deleted, sort_order = position). Everything else is the normal create / edit / delete of the framework.
 */
class SliderResource extends Resource
{
    protected string $model = Slider::class;

    protected string $icon = 'photo';

    protected string $group = 'Website';

    protected int $sort = 50;

    protected string $defaultDirection = 'asc';

    protected bool $rowDelete = true;

    public function columns(): array
    {
        return [
            Column::text('name')->searchable(),
            Column::text('key')->searchable(),
            Column::count('slides', 'Slides'),
            Column::toggle('is_active')->label('Active'),
            Column::dateTime('created_at')->label('Created')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('updated_at')->label('Updated')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function fields(): array
    {
        return [
            Field::section('Slider', [
                Field::text('name')->required()->max(120),
                Field::text('key')->label('Key (used by the website)')->help('Lowercase, no spaces. Example: home-hero')
                    ->required()->alphaDash()->unique()->max(80),
                Field::textarea('description', 2)->full(),
                Field::toggle('is_active')->label('Active')->default(true),
            ])->columns(2),
            Field::section('Slides', [$this->slidesField()])
                ->description('Drag the handle to reorder. Turn a slide off to hide it without deleting.'),
        ];
    }

    /**
     * Not a column of the slider, but an ordinary field for the form: it is read from the relation (stateUsing), checked
     * together with the other fields (so an error lands on the right slide: slides.i0.title), and removed from the
     * slider's own data before saving (see mutateBefore*). afterSave() writes it to the slides table.
     */
    private function slidesField(): Field
    {
        return Field::repeater('slides', [
            Field::hidden('id'), // keeps a slide's row (and its id) when the list is saved
            Field::text('title')->max(200),
            Field::text('subtitle')->max(200),
            Field::textarea('body', 2)->full(),
            Field::image('image', 'Image', 'sliders')->full(),
            Field::text('image_alt')->label('Image description (alt text, for SEO)')->max(200),
            Field::text('link_label')->label('Button text')->max(80),
            Field::text('link_url')->label('Button link')->max(500),
            Field::toggle('is_active')->label('Show')->default(true),
        ])->columns(2)->cloneable()->itemLabel('title')->set('itemName', 'Slide')->addLabel('Add slide')
            ->set('stateUsing', fn (Slider $slider) => $slider->slides()->orderBy('id')->get()->map(fn (Slide $s) => $s->attributesToArray())->all());
    }

    public function mutateBeforeCreate(array $data, Request $request): array
    {
        unset($data['slides']);

        return $data;
    }

    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        unset($data['slides']);

        return $data;
    }

    public function afterSave(Model $record, Request $request, string $operation): void
    {
        /** @var Slider $record */
        $posted = Schema::dehydrate([$this->slidesField()], $request->all(), $record, $operation)['slides'] ?? [];
        $existing = $record->slides()->get()->keyBy('id');

        // slides that were taken out of the form
        Slide::where('slider_id', $record->getKey())->whereNotIn('id', array_map(fn ($row) => (int) ($row['id'] ?? 0), $posted))->delete();

        $used = [];
        foreach ($posted as $position => $row) {
            $id = (int) ($row['id'] ?? 0);
            unset($row['id']);
            $row['image'] = Schema::imagePath($row['image'] ?? null); // the slides table keeps a plain path, not {path}
            $row['sort_order'] = $position + 1;

            // an id is used once: a duplicated slide carries the same hidden id and becomes a new row
            if ($id && isset($existing[$id]) && ! isset($used[$id])) {
                $existing[$id]->update($row);
                $used[$id] = true;
            } else {
                $record->slides()->create($row);
            }
        }
    }
}
