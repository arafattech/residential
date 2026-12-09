<?php

namespace App\Admin\Table;

use Closure;

/**
 * An action on the ticked rows of a list, beyond "Delete selected" (which every list has by itself).
 * It posts the ticked ids, and one chosen value, to a route.
 */
class BulkAction
{
    public ?string $icon = null;

    public ?Closure $visible = null;

    /** @var array<int|string, string>|Closure */
    public array|Closure $options = [];

    public string $field = 'value';

    public string $fieldLabel = 'Value';

    public function __construct(public string $name, public string $label, public string $routeName) {}

    public static function make(string $name, string $label, string $routeName): static
    {
        return new static($name, $label, $routeName);
    }

    /** The choice asked for before the action runs. @param  array<int|string, string>|Closure  $options */
    public function choose(string $field, string $label, array|Closure $options): static
    {
        $this->field = $field;
        $this->fieldLabel = $label;
        $this->options = $options;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function visible(Closure $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function isVisible(): bool
    {
        return $this->visible === null || (bool) ($this->visible)();
    }

    /** @return array<int|string, string> */
    public function optionList(): array
    {
        return $this->options instanceof Closure ? (array) ($this->options)() : $this->options;
    }
}
