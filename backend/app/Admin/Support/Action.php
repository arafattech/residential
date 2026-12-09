<?php

namespace App\Admin\Support;

use Closure;

/**
 * A button in the header of a list or an edit page: a link, or a POST with an optional "are you sure" question.
 * The question is shown by the one confirm dialog of the admin layout.
 */
class Action
{
    public string $color = 'gray';

    public ?string $icon = null;

    public bool $post = false;

    public ?string $confirmTitle = null;

    public ?string $confirmText = null;

    public bool $newTab = false;

    public ?Closure $visible = null;

    public function __construct(public string $label, public string $url) {}

    public static function link(string $label, string $url): static
    {
        return new static($label, $url);
    }

    public static function post(string $label, string $url): static
    {
        $a = new static($label, $url);
        $a->post = true;

        return $a;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function color(string $color): static
    {
        $this->color = $color;

        return $this;
    }

    public function confirm(string $title, ?string $text = null): static
    {
        $this->confirmTitle = $title;
        $this->confirmText = $text;

        return $this;
    }

    public function newTab(bool $on = true): static
    {
        $this->newTab = $on;

        return $this;
    }

    public function visible(Closure|bool $visible): static
    {
        $this->visible = $visible instanceof Closure ? $visible : fn () => $visible;

        return $this;
    }

    public function isVisible(): bool
    {
        return $this->visible === null || (bool) ($this->visible)();
    }
}
