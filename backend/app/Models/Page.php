<?php

namespace App\Models;

use App\Support\Frontend;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $table = 'pages';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => Frontend::revalidate(['pages']));
        static::deleted(function (self $page) {
            // a page made in the admin takes its menu item with it (the item would lead to "not found")
            if ($page->type === 'basic' && data_get($page->data, 'custom') === true) {
                MenuItem::forgetAddress($page->path);
            }
            Frontend::revalidate(['pages']);
        });
    }

    /** The pages a visitor can open: published, and not switched off by the menu (MenuItem::offPaths). */
    public function scopeLive(Builder $query): Builder
    {
        $query->where('is_published', true);
        if ($off = MenuItem::offPaths()) {
            $query->whereRaw('lower(path) not in ('.implode(',', array_fill(0, count($off), '?')).')', $off);
        }

        return $query;
    }

    /**
     * [label, colour, hint] for the "On website" column of the page list.
     *
     * @param  list<string>|null  $off  MenuItem::offPaths() when the caller has it already (a list asks once, not per row)
     */
    public function websiteState(?array $off = null): array
    {
        if (! $this->is_published) {
            return ['Hidden', 'gray', 'Switched off (Published is off).'];
        }
        if (in_array(strtolower($this->path), $off ?? MenuItem::offPaths(), true)) {
            return ['Menu off', 'warning', 'Its menu item is switched off, so the address answers “not found”. Switch the item on in Menu to show the page.'];
        }

        if (data_get($this->data, 'custom') === true && ! $this->hasVisibleSection()) {
            return ['No section', 'warning', 'Every section is switched off (or there is none), so the address answers “not found”. Open the page and show a section.'];
        }

        return ['Visible', 'success', 'Open on the website.'];
    }

    /** At least one section the website shows (a section switched off with "Hide this section" does not count). */
    public function hasVisibleSection(): bool
    {
        return collect($this->blocks ?? [])->contains(fn ($block) => isset($block['data']) && ($block['data']['is_hidden'] ?? false) !== true);
    }

    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'data' => 'array',
            'og_image' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
