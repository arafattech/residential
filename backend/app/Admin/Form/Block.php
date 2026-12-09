<?php

namespace App\Admin\Form;

/** One kind of section a builder field can hold (for example "Hero banner"). Saved as {id, type, data}. */
class Block
{
    public int $columns = 1;

    public ?int $max = null;

    /** @param  list<Field>  $schema */
    public function __construct(
        public string $type,
        public string $label,
        public array $schema,
        public ?string $icon = null,
    ) {}

    /** @param  list<Field>  $schema */
    public static function make(string $type, string $label, array $schema, ?string $icon = null): static
    {
        return new static($type, $label, $schema, $icon);
    }

    public function columns(int $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    /** At most this many blocks of this type in one builder. */
    public function maxItems(int $max): static
    {
        $this->max = $max;

        return $this;
    }
}
