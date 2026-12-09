<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Form\Schema;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\ContactForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * The forms of the website (contact, landowners, clients ...): their settings and the list of fields. The website
 * reads them from /api/v1/forms/{key}; a submitted form becomes a CRM lead (see Api\FormController).
 * The three starting forms come from App\Support\FormDefaults (the seeder installs them once); after that they live here.
 */
class FormResource extends Resource
{
    protected string $model = ContactForm::class;

    protected ?string $slug = 'forms';

    protected ?string $label = 'form';

    protected ?string $plural = 'forms';

    protected string $icon = 'clipboard';

    protected string $group = 'Website';

    protected int $sort = 80;

    /** The sales managers can edit the forms too (their questions end up as leads). */
    protected array $roles = ['Super Admin', 'Admin', 'Content Editor', 'Sales Manager'];

    // the old list had no sorting: the order the forms were made in
    protected string $defaultSort = 'id';

    protected string $defaultDirection = 'asc';

    public function columns(): array
    {
        return [
            Column::text('name')->searchable(),
            Column::text('key'),
            Column::badge('lead_type')->label('Lead type'),
            Column::text('field_count')->label('Fields')->state(fn (ContactForm $r) => count($r->fields ?? [])),
            Column::toggle('is_active')->label('Active'),
        ];
    }

    public function fields(): array
    {
        $item = $this->itemFields();

        return [
            Field::section('Form', [
                Field::text('name')->label('Name (only you see this)')->required()->max(120),
                Field::text('key')->label('Short name')->required()->alphaDash()->unique()->max(60)
                    ->help('Used inside the page. Do not change it for a form that is already on a page.'),
                Field::select('lead_type', ['contact' => 'Contact', 'client' => 'Client', 'landowner' => 'Landowner'])
                    ->label('Type of lead it creates')->required(),
                Field::select('style', ['underline' => 'Lines (Contact Us)', 'box' => 'Boxes in two columns (Landowners, Clients)'])
                    ->label('Look')->required(),
                Field::text('submit_label')->default('Submit')->max(60),
                Field::email('notify_email')->label('Send an email to')->max(255)
                    ->help('Empty = the email address in Site Settings (Landowners use the land email).'),
                Field::textarea('success_message', 2)->full()->help('Shown after a successful send.'),
                Field::toggle('is_active')->label('Active (visible and accepting messages)')->default(true),
            ])->columns(2),
            Field::section('Fields', [
                Field::repeater('fields', $item)->label('Fields (drag to reorder)')
                    ->columns(2)->reorderable()->collapsible()->cloneable()
                    ->itemLabel('label')->set('itemName', 'Field')
                    ->addLabel('Add field')->minItems(1)
                    // like the old form, a new form starts with one empty field
                    ->defaultItems(fn () => [Schema::defaults($item, 'create')]),
            ]),
        ];
    }

    /** The fields of ONE field of the form (label, short name, type ...). @return list<Field> */
    private function itemFields(): array
    {
        return [
            // leaving the label with an empty short name makes the short name from it ("Contact Number" -> contact_number)
            Field::text('label')->required()->max(80)->set('snakeTarget', 'key'),
            Field::text('key')->label('Short name')->required()->alphaDash()->max(40)->distinct()
                ->help('Letters, numbers and _ only.'),
            Field::select('type', ['text' => 'Short text', 'email' => 'Email', 'tel' => 'Phone number', 'textarea' => 'Long text'])
                ->required()->default('text')->noBlank(),
            Field::select('maps_to', ['' => 'Added to the lead message'] + ContactForm::LEAD_FIELDS)
                ->label('Goes into the lead as')->default('')->noBlank()
                ->help('Name, email and phone fill the lead columns so the sales team can search them.'),
            Field::toggle('required')->default(false),
            Field::select('column', ['left' => 'Left', 'right' => 'Right'])->label('Column (box look)')->default('left')->noBlank(),
            Field::text('placeholder')->max(120),
            Field::text('hint')->label('Small hint under the label')->max(120),
        ];
    }

    public function mutateBeforeCreate(array $data, Request $request): array
    {
        return $this->tidy($data);
    }

    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        return $this->tidy($data);
    }

    /**
     * Keep the stored shape the same as FormDefaults makes it: every field has all its keys, and "nothing" is an empty
     * text (the form hands over null for an empty box). The submit button text falls back to its default, the column
     * cannot be empty.
     */
    private function tidy(array $data): array
    {
        $data['fields'] = array_map(fn (array $field) => array_merge($field, [
            'maps_to' => $field['maps_to'] ?? '',
            'placeholder' => $field['placeholder'] ?? '',
            'hint' => $field['hint'] ?? '',
        ]), $data['fields'] ?? []);
        $data['submit_label'] ??= 'Submit';

        return $data;
    }
}
