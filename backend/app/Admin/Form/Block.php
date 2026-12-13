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

    /** The name of the section without the explanation in brackets: "Story (heading, image ...)" gives "Story". */
    public function title(): string
    {
        return $this->split()[0];
    }

    /** The explanation in the brackets at the end of the label ("heading, image ..."), empty when there is none. */
    public function hint(): string
    {
        return $this->split()[1];
    }

    /** @return array{0: string, 1: string} */
    private function split(): array
    {
        if (preg_match('/^(.+?)\s*\((.+)\)\s*$/u', $this->label, $m)) {
            return [$m[1], mb_strtoupper(mb_substr($m[2], 0, 1)).mb_substr($m[2], 1)];
        }

        return [$this->label, ''];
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
