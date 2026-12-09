<?php

namespace App\Admin\Dashboard;

/** One number card: a label, the number, a line of text under it (with a trend arrow) and an optional small graph. */
final class Stat
{
    public ?string $description = null;

    /** Name of an icon of the sprite, or '' for none. */
    public string $icon = '';

    /** success | danger | gray: colours the text under the number and the small graph. */
    public string $color = 'gray';

    /** @var list<int>|null */
    public ?array $chart = null;

    public function __construct(public readonly string $label, public readonly int|string $value) {}

    public static function make(string $label, int|string $value): self
    {
        return new self($label, $value);
    }

    public function description(?string $text): self
    {
        $this->description = $text;

        return $this;
    }

    public function color(string $color): self
    {
        $this->color = $color;

        return $this;
    }

    /** @param  list<int>|null  $data */
    public function chart(?array $data): self
    {
        $this->chart = $data;

        return $this;
    }

    /** Text, arrow and colour from DashboardRange::trend(): [description, icon, colour]. */
    public function trend(array $trend): self
    {
        [$this->description, $this->icon, $this->color] = $trend;

        return $this;
    }

    /** The number as shown on the card (1,284). Text such as "50%" stays as it is. */
    public function shown(): string
    {
        return is_int($this->value) ? number_format($this->value) : $this->value;
    }
}
