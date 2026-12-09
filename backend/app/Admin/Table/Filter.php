<?php

namespace App\Admin\Table;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/** A filter of a list: a choice, an on/off switch or a date range. */
class Filter
{
    public ?string $label = null;

    public ?Closure $visible = null;

    public bool $multiple = false;

    public ?string $column = null;

    /** @var array<int|string, string>|Closure */
    public array|Closure $options = [];

    public ?Closure $query = null;

    public function __construct(public string $type, public string $name) {}

    /** @param  array<int|string, string>|Closure  $options  value => label */
    public static function select(string $name, array|Closure $options): static
    {
        $f = new static('select', $name);
        $f->options = $options;

        return $f;
    }

    /** A choice from a table, matching a foreign key column on the list's own table. */
    public static function relation(string $name, string $column, string $modelClass, string $labelColumn = 'name'): static
    {
        $f = static::select($name, fn () => $modelClass::query()->orderBy($labelColumn)->pluck($labelColumn, (new $modelClass)->getKeyName())->all());
        $f->column = $column;

        return $f;
    }

    /** An on/off switch. @param  Closure(Builder): mixed  $query */
    public static function toggle(string $name, Closure $query): static
    {
        $f = new static('toggle', $name);
        $f->query = $query;

        return $f;
    }

    public static function dateRange(string $name, string $column): static
    {
        $f = new static('daterange', $name);
        $f->column = $column;

        return $f;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function multiple(bool $on = true): static
    {
        $this->multiple = $on;

        return $this;
    }

    public function column(string $column): static
    {
        $this->column = $column;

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
        return $this->label ?? (string) Str::of($this->name)->replace(['_', '-'], ' ')->lower()->ucfirst();
    }

    /** @return array<int|string, string> */
    public function optionList(): array
    {
        return $this->options instanceof Closure ? (array) ($this->options)() : $this->options;
    }

    /** Is anything chosen? A date range posted with both ends empty, or a list holding only '', is not. */
    public function isActive(mixed $value): bool
    {
        if (! $this->isVisible()) {
            return false;
        }
        if ($this->type === 'toggle') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) array_filter(Arr::flatten((array) $value), fn ($v) => $v !== null && $v !== '');
    }

    public function apply(Builder $q, mixed $value): void
    {
        if (! $this->isActive($value)) {
            return;
        }
        $column = $this->column ?? $this->name;

        match ($this->type) {
            'select' => $this->multiple || is_array($value)
                ? $q->whereIn($column, array_values(array_filter((array) $value, fn ($v) => $v !== '')))
                : $q->where($column, $value),
            'toggle' => $value ? ($this->query)($q) : null,
            'daterange' => $q
                ->when($value['from'] ?? null, fn ($q, $v) => $q->whereDate($column, '>=', $v))
                ->when($value['until'] ?? null, fn ($q, $v) => $q->whereDate($column, '<=', $v)),
            default => null,
        };
    }
}
