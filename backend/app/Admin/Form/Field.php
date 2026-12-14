<?php

namespace App\Admin\Form;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One form field, or one layout block (section, tabs). Fluent on purpose, so a resource reads like a short
 * description of its form:
 *
 *     Field::text('name')->required()->max(160)->help('Shown on the card.')
 *
 * Layout blocks hold children. Repeater and builder hold the fields of their items (builder: one set per block type).
 * How a field is shown is in resources/views/admin/form/types/<type>.blade.php, how it is read back and checked is in
 * Schema.php. A field never touches the database itself.
 */
class Field
{
    public const LAYOUT = ['section', 'tabs', 'tab'];

    public ?string $label = null;

    public ?string $help = null;

    public ?string $placeholder = null;

    public bool $required = false;

    public mixed $default = null;

    /** @var list<mixed> extra Laravel validation rules (strings, Rule objects or closures) */
    public array $rules = [];

    public ?int $max = null;

    public int|float|null $minValue = null;

    public int|float|null $maxValue = null;

    /** Shown, but never read back from the request. */
    public bool $readonly = false;

    /** Not a column of the record: it is read and written by the resource itself. */
    public bool $virtual = false;

    public bool $unique = false;

    public bool $alphaDash = false;

    public bool $distinct = false;

    /** 1 = one grid cell, 0 = the whole row. */
    public int $span = 1;

    /** @var ?Closure(?Model, string): bool  server side: is this field part of the form for this record */
    public ?Closure $visible = null;

    /** @var ?array{0: string, 1: list<string>}  browser side: only show while another field has one of these values */
    public ?array $showWhen = null;

    /** @var list<Field> children of a layout block, or the item fields of a repeater */
    public array $children = [];

    /** @var array<string, mixed> everything that only a few field types use */
    public array $o = [];

    public function __construct(public string $type, public string $name = '') {}

    // ---- factories ----------------------------------------------------------------------------------------------

    public static function make(string $type, string $name = ''): static
    {
        return new static($type, $name);
    }

    public static function text(string $name): static
    {
        return (new static('text', $name))->set('inputType', 'text');
    }

    public static function email(string $name): static
    {
        return (new static('text', $name))->set('inputType', 'email');
    }

    public static function url(string $name): static
    {
        return (new static('text', $name))->set('inputType', 'url');
    }

    public static function tel(string $name): static
    {
        return (new static('text', $name))->set('inputType', 'tel');
    }

    public static function password(string $name): static
    {
        return (new static('text', $name))->set('inputType', 'password');
    }

    public static function number(string $name): static
    {
        return new static('number', $name);
    }

    public static function textarea(string $name, int $rows = 3): static
    {
        return (new static('textarea', $name))->set('rows', $rows);
    }

    /** @param  array<int|string, string>|Closure  $options  value => label */
    public static function select(string $name, array|Closure $options = []): static
    {
        return (new static('select', $name))->set('options', $options);
    }

    public static function toggle(string $name): static
    {
        return new static('toggle', $name);
    }

    /** The grid of the Roles page: a checkbox for every permission of Access::areas(). Its value is the list of ticked permission names. */
    public static function permissions(string $name): static
    {
        return new static('permissions', $name);
    }

    public static function date(string $name): static
    {
        return new static('date', $name);
    }

    public static function datetime(string $name): static
    {
        return new static('datetime', $name);
    }

    /** @param  list<string>  $toolbar  bold, italic, underline, h2, h3, link, blockquote, bulletList, orderedList, undo, redo */
    public static function rich(string $name, array $toolbar = ['bold', 'italic', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo']): static
    {
        return (new static('rich', $name))->set('toolbar', $toolbar);
    }

    /** One picture, stored as {path} in a JSON column (public disk). The form edits the plain path. */
    public static function image(string $name, ?string $label = null, string $directory = 'projects'): static
    {
        return (new static('image', $name))->label($label)->set('directory', $directory)->set('maxKb', 15360);
    }

    /** Several pictures, stored as a list of {path} (reorderable grid). */
    public static function images(string $name, ?string $label = null, string $directory = 'projects'): static
    {
        return (new static('images', $name))->label($label)->set('directory', $directory)->set('maxKb', 15360);
    }

    /** A short mp4/webm video stored as a plain path (public disk). */
    public static function video(string $name, ?string $label = null): static
    {
        return (new static('video', $name))->label($label)->set('directory', 'videos')->set('maxKb', 51200);
    }

    /** A file stored as a plain path string (logos, favicon ...). */
    public static function file(string $name, ?string $label = null, string $directory = 'branding', array $accept = ['image/svg+xml', 'image/png', 'image/webp', 'image/jpeg', 'image/gif']): static
    {
        return (new static('file', $name))->label($label)->set('directory', $directory)->set('accept', $accept)->set('maxKb', 5120);
    }

    /** A PDF (brochure, price list) stored as a plain path string in the documents folder. */
    public static function document(string $name, ?string $label = null, string $directory = 'documents'): static
    {
        return (new static('file', $name))->label($label)->set('kind', 'document')->set('directory', $directory)->set('accept', ['application/pdf'])->set('maxKb', 20480);
    }

    /** Reads a text file in the browser and puts its text into another field. Nothing is uploaded or stored. */
    public static function fileReader(string $name, string $into): static
    {
        return (new static('filereader', $name))->set('into', $into)->readonly();
    }

    public static function color(string $name): static
    {
        return new static('color', $name);
    }

    public static function hidden(string $name): static
    {
        return new static('hidden', $name);
    }

    /** Text that is not an input. @param  Closure(?Model, array): string  $content */
    public static function placeholder(string $name, Closure $content): static
    {
        return (new static('placeholder', $name))->set('content', $content)->readonly();
    }

    /** Raw HTML (already safe) built from the form values, for example a preview. @param  Closure(array): string  $html */
    public static function preview(string $name, string $watch, Closure $html): static
    {
        return (new static('preview', $name))->set('watch', $watch)->set('html', $html)->readonly();
    }

    /** @param  list<Field>  $schema */
    public static function repeater(string $name, array $schema): static
    {
        $f = new static('repeater', $name);
        $f->children = $schema;

        return $f->set('reorderable', true)->set('addLabel', 'Add item');
    }

    /** A repeater of single text values, saved as a plain list of strings. */
    public static function wordList(string $name, string $label = 'Word'): static
    {
        $f = new static('repeater', $name);
        $f->children = [static::text('word')->label($label)->required()];

        return $f->set('simple', true)->set('reorderable', true)->set('addLabel', 'Add item');
    }

    /** @param  list<Block>  $blocks */
    public static function builder(string $name, array $blocks): static
    {
        return (new static('builder', $name))->set('blocks', $blocks)->set('reorderable', true)->set('addLabel', 'Add section');
    }

    /** @param  list<Field>  $children */
    public static function section(?string $title, array $children): static
    {
        $f = new static('section');
        $f->label = $title;
        $f->children = $children;

        return $f;
    }

    /** @param  list<Field>  $tabs  made with Field::tab() */
    public static function tabs(string $name, array $tabs): static
    {
        $f = new static('tabs', $name);
        $f->children = $tabs;

        return $f;
    }

    /** @param  list<Field>  $children */
    public static function tab(string $label, array $children): static
    {
        $f = new static('tab');
        $f->label = $label;
        $f->children = $children;

        return $f;
    }

    /** A text field for a web address: tidied on leaving the field, unique, letters/numbers/dashes only. */
    public static function slug(int $max = 190, ?string $help = null, string $name = 'slug'): static
    {
        return static::text($name)->required()->alphaDash()->unique()->max($max)->set('slug', true)
            ->help(($help ? $help.' ' : '').'Made from the name automatically; you can change it. Letters, numbers and dashes only.');
    }

    // ---- common options -----------------------------------------------------------------------------------------

    public function set(string $key, mixed $value): static
    {
        $this->o[$key] = $value;

        return $this;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->o[$key] ?? $default;
    }

    public function label(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function help(?string $help): static
    {
        $this->help = $help;

        return $this;
    }

    public function placeholderText(?string $text): static
    {
        $this->placeholder = $text;

        return $this;
    }

    public function required(bool $on = true): static
    {
        $this->required = $on;

        return $this;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    public function rule(mixed ...$rules): static
    {
        array_push($this->rules, ...$rules);

        return $this;
    }

    public function max(?int $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function range(int|float|null $min, int|float|null $max = null): static
    {
        $this->minValue = $min;
        $this->maxValue = $max;

        return $this;
    }

    public function readonly(bool $on = true): static
    {
        $this->readonly = $on;

        return $this;
    }

    public function virtual(?Closure $stateUsing = null): static
    {
        $this->virtual = true;

        return $this->set('stateUsing', $stateUsing);
    }

    public function unique(bool $on = true): static
    {
        $this->unique = $on;

        return $this;
    }

    public function alphaDash(bool $on = true): static
    {
        $this->alphaDash = $on;

        return $this;
    }

    public function distinct(bool $on = true): static
    {
        $this->distinct = $on;

        return $this;
    }

    public function span(int $columns): static
    {
        $this->span = $columns;

        return $this;
    }

    public function full(): static
    {
        $this->span = 0;

        return $this;
    }

    /** @param  Closure(?Model, string): bool  $visible */
    public function visible(Closure $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    /** @param  string|list<string>  $values */
    public function showWhen(string $field, string|array $values): static
    {
        $this->showWhen = [$field, (array) $values];

        return $this;
    }

    // ---- type specific options ----------------------------------------------------------------------------------

    /** @param  array<int|string, string>|Closure  $options */
    public function options(array|Closure $options): static
    {
        return $this->set('options', $options);
    }

    /** Options from a table: value = id, text = a column. */
    public function relation(string $modelClass, string $labelColumn = 'name', ?Closure $scope = null): static
    {
        return $this->set('options', function () use ($modelClass, $labelColumn, $scope) {
            $q = $modelClass::query();
            if ($scope) {
                $scope($q);
            }

            return $q->orderBy($labelColumn)->pluck($labelColumn, (new $modelClass)->getKeyName())->all();
        });
    }

    public function multiple(bool $on = true): static
    {
        return $this->set('multiple', $on);
    }

    /** A select that opens a list with a search box (the plain select stays underneath and holds the value). */
    public function searchable(bool $on = true): static
    {
        return $this->set('searchable', $on);
    }

    /**
     * How the rows of a searchable select look: value => "main" (bold), "sub" (normal, indented) or "hidden" (not listed,
     * only shown while it is the chosen one). A value that is not here is a plain row. Makes the select searchable.
     *
     * @param  array<int|string, string>|Closure  $tiers
     */
    public function tiers(array|Closure $tiers): static
    {
        return $this->set('tiers', $tiers)->searchable();
    }

    /** @return array<int|string, string> */
    public function tierList(): array
    {
        $t = $this->get('tiers', []);

        return $t instanceof Closure ? (array) $t() : $t;
    }

    /** Hide the empty choice (the field always has a value). */
    public function noBlank(bool $on = true): static
    {
        return $this->set('noBlank', $on);
    }

    public function inputType(string $type): static
    {
        return $this->set('inputType', $type);
    }

    public function rows(int $rows): static
    {
        return $this->set('rows', $rows);
    }

    public function reveal(bool $on = true): static
    {
        return $this->set('reveal', $on);
    }

    public function step(string $step): static
    {
        return $this->set('step', $step);
    }

    /** Dates and times: hide the seconds. */
    public function directory(string $directory): static
    {
        return $this->set('directory', $directory);
    }

    /** Fill the slug field named $slugField while a new record is created and the person has not typed a slug by hand. */
    public function slugTarget(string $slugField = 'slug'): static
    {
        return $this->set('slugTarget', $slugField);
    }

    /**
     * A new record starts with this field made from other fields: "{name} | {address}". Every {field} in the text
     * must have a value, otherwise the field stays empty. The person can type their own text; the form keeps the
     * automatic text in step with the other fields only while the person has not (forms.js), and the server makes the
     * same text when a new record is saved with the field empty (Schema::autoFilled).
     */
    public function autoFill(string $template): static
    {
        return $this->set('autoFill', $template);
    }

    /** Columns of the grid inside a section or a repeater item. */
    public function columns(int $columns): static
    {
        return $this->set('columns', $columns);
    }

    public function collapsed(bool $on = true): static
    {
        return $this->set('collapsed', $on)->set('collapsible', true);
    }

    public function collapsible(bool $on = true): static
    {
        return $this->set('collapsible', $on);
    }

    public function description(?string $text): static
    {
        return $this->set('description', $text);
    }

    // repeater / builder

    public function cloneable(bool $on = true): static
    {
        return $this->set('cloneable', $on);
    }

    public function reorderable(bool $on = true): static
    {
        return $this->set('reorderable', $on);
    }

    /** The name of an item field whose value labels the collapsed item. */
    public function itemLabel(string $field, ?string $secondField = null): static
    {
        return $this->set('itemLabel', $field)->set('itemLabel2', $secondField);
    }

    public function addLabel(string $label): static
    {
        return $this->set('addLabel', $label);
    }

    public function minItems(int $n): static
    {
        return $this->set('minItems', $n);
    }

    public function maxItems(int $n): static
    {
        return $this->set('maxItems', $n);
    }

    /** Show the items in a grid with this many columns. */
    public function grid(int $columns): static
    {
        return $this->set('grid', $columns);
    }

    /** Items put in a new record: list of item values, or a closure(operation) returning it. */
    public function defaultItems(array|Closure $items): static
    {
        return $this->default($items);
    }

    // ---- helpers for the views and for Schema -------------------------------------------------------------------

    public function isLayout(): bool
    {
        return in_array($this->type, self::LAYOUT, true);
    }

    /** Fields that do not post a value. */
    public function isDisplayOnly(): bool
    {
        return in_array($this->type, ['placeholder', 'preview', 'filereader'], true);
    }

    public function isVisible(?Model $record, string $operation): bool
    {
        return $this->visible === null || (bool) ($this->visible)($record, $operation);
    }

    public function labelText(): string
    {
        if ($this->label !== null) {
            return $this->label;
        }

        return (string) Str::of($this->name)->afterLast('.')->replace(['_', '-'], ' ')->lower()->ucfirst();
    }

    /** @return array<int|string, string> value => label */
    public function optionList(): array
    {
        $o = $this->get('options', []);

        return $o instanceof Closure ? (array) $o() : $o;
    }

    public function defaultValue(string $operation): mixed
    {
        return $this->default instanceof Closure ? ($this->default)($operation) : $this->default;
    }
}
