<?php

namespace App\Models;

use App\Support\Frontend;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $guarded = [];

    protected $casts = ['open_in_new_tab' => 'boolean', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        // the menu also switches pages off (see offPaths), so the pages the site has cached go with it
        $flush = fn () => Frontend::layoutChanged(['pages']);
        static::saved($flush);
        static::deleted($flush);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * The menu as the website gets it: switched-on items in order, each one under a parent that is on as well
     * (switch a parent off and its sub-menu goes with it). This is the one place that decides what shows.
     *
     * @return list<array{id: int, label: string, url: ?string, new_tab: bool, children: list<array>}>
     */
    public static function tree(): array
    {
        $byParent = static::query()->where('menu', 'main')->where('is_active', true)->orderBy('sort_order')->get()->groupBy('parent_id');
        $node = function (self $i) use (&$node, $byParent): array {
            return [
                'id' => $i->id,
                'label' => $i->label,
                'url' => $i->url,
                'new_tab' => $i->open_in_new_tab,
                'children' => ($byParent[$i->id] ?? collect())->map($node)->values()->all(),
            ];
        };

        return ($byParent[null] ?? collect())->map($node)->values()->all();
    }

    /**
     * Addresses the menu has switched off: an item links there and none of the items for that address shows (it is off
     * itself, or sits under a parent that is). The website answers "not found" for them, even when the address is typed.
     * An address no item links to is not touched, and the home page can never be switched off.
     *
     * @return list<string> as the pages store them: lower case, no slash at the start or end ("about-us/our-story")
     */
    public static function offPaths(): array
    {
        $addresses = fn (iterable $urls) => collect($urls)->map(fn ($url) => self::addressOf($url))->filter()->unique();
        $showing = $addresses(self::urlsIn(self::tree()));
        $linked = $addresses(static::query()->where('menu', 'main')->pluck('url'));

        return $linked->diff($showing)->values()->all();
    }

    /** "/About-Us/Our-Story/?x=1#top" gives "about-us/our-story". Empty for no link, a web address, "#top" or the home page. */
    public static function addressOf(?string $url): string
    {
        $url = trim((string) $url);
        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return '';
        }

        return strtolower(trim((string) parse_url($url, PHP_URL_PATH), '/'));
    }

    /**
     * The page at this address is gone: its menu items would lead nowhere. An item without sub-menu is removed; one
     * that has a sub-menu stays (its children are still good) and just loses the link, like a heading.
     *
     * @param  string  $path  as the pages store it ("privacy-policy", "about-us/our-story")
     */
    public static function forgetAddress(string $path): void
    {
        $path = strtolower(trim($path, '/'));
        if ($path === '') {
            return;
        }
        foreach (static::query()->where('menu', 'main')->withCount('children')->get() as $item) {
            if (self::addressOf($item->url) !== $path) {
                continue;
            }
            $item->children_count > 0 ? $item->update(['url' => null]) : $item->delete();
        }
    }

    /** @param  list<array>  $nodes  @return list<?string> */
    private static function urlsIn(array $nodes): array
    {
        $urls = [];
        foreach ($nodes as $node) {
            $urls[] = $node['url'];
            array_push($urls, ...self::urlsIn($node['children']));
        }

        return $urls;
    }
}
