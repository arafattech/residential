<?php

namespace App\Admin\Table;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One column of a list. Fluent, like Field:
 *
 *     Column::text('name')->searchable()->sortable()
 *     Column::badge('kind')->label('Type')
 *     Column::toggle('is_published')->label('Published')
 *
 * A dotted name reads through a relation (department.name) or into a JSON column (header_image.path).
 */
class Column
{
    public ?string $label = null;

    public bool $searchable = false;

    public bool $sortable = false;

    public bool $toggleable = false;

    public bool $hiddenByDefault = false;

    public bool $wrap = false;

    public bool $bold = false;

    public ?int $limit = null;

    public ?string $dateFormat = null;

    public ?string $placeholder = null;

    public ?string $countsRelation = null;

    public ?Closure $state = null;

    public ?Closure $format = null;

    public ?Closure $color = null;

    public ?Closure $tooltip = null;

    public ?Closure $visible = null;

    public ?Closure $href = null;

    public ?string $width = null;

    public function __construct(public string $type, public string $name) {}

    public static function text(string $name): static
    {
        return new static('text', $name);
    }

    public static function badge(string $name): static
    {
        return new static('badge', $name);
    }

    public static function toggle(string $name): static
    {
        return new static('toggle', $name);
    }

    public static function image(string $name): static
    {
        return new static('image', $name);
    }

    public static function date(string $name, string $format = 'd M Y'): static
    {
        $c = new static('text', $name);
        $c->dateFormat = $format;

        return $c;
    }

    public static function dateTime(string $name, string $format = 'd M Y H:i'): static
    {
        return static::date($name, $format);
    }

    /** Raw HTML made by a closure (only for markup you built yourself). */
    public static function html(string $name, Closure $format): static
    {
        $c = new static('html', $name);
        $c->format = $format;

        return $c;
    }

    /** A number badge: how many related rows there are. */
    public static function count(string $relation, ?string $label = null): static
    {
        $c = new static('badge', Str::snake($relation).'_count');
        $c->countsRelation = $relation;
        $c->label = $label;

        return $c;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function searchable(bool $on = true): static
    {
        $this->searchable = $on;

        return $this;
    }

    public function sortable(bool $on = true): static
    {
        $this->sortable = $on;

        return $this;
    }

    /** The person can hide it with the "Columns" menu. */
    public function toggleable(bool $hiddenByDefault = false): static
    {
        $this->toggleable = true;
        $this->hiddenByDefault = $hiddenByDefault;

        return $this;
    }

    public function wrap(bool $on = true): static
    {
        $this->wrap = $on;

        return $this;
    }

    public function bold(bool $on = true): static
    {
        $this->bold = $on;

        return $this;
    }

    public function limit(int $chars): static
    {
        $this->limit = $chars;

        return $this;
    }

    public function placeholder(string $text): static
    {
        $this->placeholder = $text;

        return $this;
    }

    public function width(string $css): static
    {
        $this->width = $css;

        return $this;
    }

    /** Where the value comes from, when it is not a plain column. @param  Closure(Model): mixed  $state */
    public function state(Closure $state): static
    {
        $this->state = $state;

        return $this;
    }

    /** Change how the value is written. @param  Closure(mixed, Model): mixed  $format */
    public function format(Closure $format): static
    {
        $this->format = $format;

        return $this;
    }

    /** Badge or text colour: gray, success, warning, danger, info, primary or null. @param  Closure(mixed, Model): ?string  $color */
    public function color(Closure $color): static
    {
        $this->color = $color;

        return $this;
    }

    /** @param  Closure(Model): ?string  $tooltip */
    public function tooltip(Closure $tooltip): static
    {
        $this->tooltip = $tooltip;

        return $this;
    }

    /** @param  Closure(): bool  $visible */
    public function visible(Closure $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function isVisible(): bool
    {
        return $this->visible === null || (bool) ($this->visible)();
    }

    public function labelText(): string
    {
        if ($this->label !== null) {
            return $this->label;
        }

        return (string) Str::of($this->name)->replace('.', ' ')->replace(['_', '-'], ' ')->lower()->ucfirst();
    }

    /** The raw value of this column for a row. */
    public function value(Model $record): mixed
    {
        return $this->state ? ($this->state)($record) : data_get($record, $this->name);
    }

    /** The value as text for the cell (dates formatted, long text cut, placeholder for empty). */
    public function display(Model $record): ?string
    {
        $v = $this->value($record);
        if ($this->format && $this->type !== 'html') {
            $v = ($this->format)($v, $record);
        }
        if ($v !== null && $v !== '' && $this->dateFormat) {
            $v = Carbon::parse($v)->format($this->dateFormat);
        }
        if (is_array($v)) {
            $v = implode(', ', array_map(fn ($x) => is_scalar($x) ? (string) $x : json_encode($x), $v));
        }
        if ($v === null || $v === '') {
            return $this->placeholder;
        }
        $v = (string) $v;

        return $this->limit ? Str::limit($v, $this->limit) : $v;
    }
}
