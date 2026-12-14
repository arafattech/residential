<?php

namespace App\Admin\Resources;

use App\Admin\Access;
use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Resources\Pages\CmsBlocksForm;
use App\Admin\Resources\Pages\HomeBlocksForm;
use App\Admin\Table\Column;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The pages of the website (home, about, projects index ...). Editors change what is on them and can add ordinary
 * pages (Privacy Policy, Terms ...): a title, a web address and sections, no developer needed.
 *
 * A page made here is marked in its `data` (custom) and only such a page can be deleted or have its address changed.
 * The built-in pages (home, the project and team lists, the imported About pages ...) can be edited, never removed.
 *
 * What the edit form shows depends on the type of the page (it never changes after the page exists).
 */
class PageResource extends Resource
{
    /** First part of an address the website itself answers (its own routes and files): no page may sit there. */
    private const RESERVED = ['admin', 'api', 'brochure', 'career', 'news-events', 'projects', 'sitemaps', 'sitemap.xml', 'robots.txt', '_next'];

    /** Whole addresses that the website redirects somewhere else (next.config.ts). */
    private const REDIRECTED = ['about-us', 'contact'];

    protected string $model = Page::class;

    protected string $icon = 'document';

    protected string $group = 'Website';

    protected int $sort = 56; // right below Menu (55) in the Website group

    protected string $defaultDirection = 'asc';

    // creating is open; deleting is open too but canDelete() only says yes to pages made here
    protected bool $creatable = true;

    protected bool $deletable = true;

    /** A page made in the admin (the only kind that can be deleted and have its address changed). */
    public static function isCustom(?Model $page): bool
    {
        return $page instanceof Page && $page->type === 'basic' && data_get($page->data, 'custom') === true;
    }

    public function canDelete(?User $user, ?Model $record = null): bool
    {
        return self::isCustom($record) && Access::can($user, $this->permission('delete'));
    }

    public function columns(): array
    {
        $off = null; // the menu is asked once for the whole list, not once per row
        $state = function (Page $page) use (&$off) {
            return $page->websiteState($off ??= MenuItem::offPaths());
        };

        return [
            Column::text('title')->searchable()->sortable(),
            Column::text('slug')->searchable(),
            Column::badge('type'),
            Column::text('seo_title')->searchable()->toggleable(),
            Column::toggle('is_published')->label('Published'),
            Column::badge('on_website')->label('On website')
                ->state(fn (Page $page) => $state($page)[0])
                ->color(fn ($value, Page $page) => $state($page)[1])
                ->tooltip(fn (Page $page) => $state($page)[2]),
            Column::dateTime('published_at')->sortable(),
            Column::dateTime('created_at')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('updated_at')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function fields(): array
    {
        $type = fn (string ...$types) => fn (?Model $page) => in_array($page?->type, $types, true);

        $creating = fn (?Model $page, string $operation) => $operation === 'create';
        $madeHere = fn (?Model $page, string $operation) => $operation === 'create' || self::isCustom($page);

        return [
            Field::section('Page', [
                Field::text('title')->required()->max(255)->slugTarget(),
                Field::slug(190, 'The last part of the web address, for example privacy-policy. Changing it later breaks existing links, and the Menu item that points to it must be changed too.')
                    ->label('Web address')->rule($this->addressRule()),
                Field::select('menu_place', fn () => $this->menuPlaces()[0])->tiers(fn () => $this->menuPlaces()[1])
                    ->label('Show in menu')->noBlank()->default('choose')->required()
                    ->help('A page is only reachable from the website menu when it has a menu item. Pick where it goes, or “Not in the menu”.')
                    ->rule(fn (string $attribute, mixed $value, \Closure $fail) => $value === 'choose' ? $fail('Choose where the page shows in the menu, or “Not in the menu”.') : null)
                    ->visible($creating),
                Field::text('menu_label')->label('Menu label')->max(100)
                    ->help('The name in the menu. Empty = the page title.')
                    ->showWhen('menu_place', $this->menuChoicesWithALabel())->visible($creating),
                Field::select('parent_path', fn () => $this->groups())->label('Address starts with')->noBlank()->default('top')
                    ->help('Only changes the web address, not the menu. Keep the first choice unless the page belongs with the About us or Contact pages.')
                    ->visible($creating),
                Field::placeholder('address', fn (?Model $page, array $state) => $this->addressText($page, $state))
                    ->label('Address on the website')->full(),
                Field::placeholder('menu_state', fn (?Model $page) => $this->menuState($page))
                    ->label('In the menu')->full()->visible(fn (?Model $page, string $operation) => $operation === 'edit' && self::isCustom($page)),
                Field::toggle('is_published')->label('Published')->default(true)
                    ->help('Off: the address answers “not found”. It does too while the page\'s item in Menu is switched off.'),
                Field::text('type')->readonly()->visible(fn (?Model $page, string $operation) => $operation !== 'create'),
            ])->columns(2),

            // the header keys are written one by one into `data`, so the other (imported) keys of `data` stay as they are
            Field::section('Header', [
                Field::text('data.header_title')->label('Heading')->max(160),
                Field::image('data.header_image', 'Header image', 'pages'),
            ])->columns(2)->visible($type('projects_index')),

            Field::section('Header', [
                Field::text('data.subtitle')->label('Line on the right of the heading')->max(120)->help('For example Stay updated with us.'),
            ])->visible($type('news_index')),

            Field::section('Content', [(new HomeBlocksForm)->builder()])->visible($type('home')),

            // a page made here always has the sections; a page without any is not shown on the website, so one is required
            Field::section('Content', [(new CmsBlocksForm)->builder()])->visible($madeHere),

            // pages whose blocks are still in the imported shape are not edited here
            Field::section('Content', [(new CmsBlocksForm)->builder()])
                ->visible(fn (?Model $page, string $operation) => ! $madeHere($page, $operation) && in_array($page?->type, ['basic', 'team_index', 'jobs_index'], true) && $this->isCanonical($page->blocks)),

            Field::section('SEO', [
                Field::text('seo_title')->max(70)->help('Browser tab and search result title.'),
                Field::textarea('seo_description', 3)->max(200),
                Field::image('og_image', 'Share image', 'seo'),
            ])->columns(1)->collapsed(),
        ];
    }

    /**
     * Same as the old save hook: an empty header field is not written, so its stored value stays.
     * (The old form dropped every null value of `data` before it merged the form into the stored keys.)
     */
    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        $data = array_filter($data, fn ($value, $key) => ! (str_starts_with($key, 'data.') && $value === null), ARRAY_FILTER_USE_BOTH);

        if (self::isCustom($record)) {
            $this->needSections($data);
            // the address follows the web address: same group, new last part (built-in pages keep theirs, links to them exist)
            if (isset($data['slug']) && $data['slug'] !== $record->slug) {
                $group = str_contains($record->path, '/') ? Str::beforeLast($record->path, '/') : null;
                $data['path'] = ($group ? $group.'/' : '').$data['slug'];
            }
        }

        return $data;
    }

    /** A new page: an ordinary ("basic") page, marked as made here, at the address the group and the web address make. */
    public function mutateBeforeCreate(array $data, Request $request): array
    {
        $this->needSections($data);
        $group = $this->groupOf((string) ($data['parent_path'] ?? 'top'));
        $place = (string) ($data['menu_place'] ?? 'none');
        unset($data['parent_path'], $data['menu_place'], $data['menu_label']); // not columns (the menu is done in afterSave)

        $data['path'] = ($group ? $group.'/' : '').$data['slug'];
        $this->noSecondMenuItem($data['path'], $place);
        $data['type'] = 'basic';
        $data['data.custom'] = true;
        $data['published_at'] = ($data['is_published'] ?? true) ? now() : null;

        return $data;
    }

    /** A new menu item for an address the menu already links to would be a double: point the editor at the item that exists. */
    private function noSecondMenuItem(string $path, string $place): void
    {
        if ($place !== 'top' && ! str_starts_with($place, 'under:')) {
            return;
        }
        $existing = MenuItem::query()->where('menu', 'main')->get()->first(fn (MenuItem $item) => MenuItem::addressOf($item->url) === strtolower($path));
        if ($existing) {
            throw ValidationException::withMessages(['menu_place' => "The menu already has an item for /{$path}: “{$existing->label}”. Choose “Use the menu item ...” for it, or “Not in the menu”."]);
        }
    }

    /** The menu item of a new page is made (or the one picked gets the page's link) in the same save. */
    public function afterSave(Model $record, Request $request, string $operation): void
    {
        if ($operation === 'create' && $record instanceof Page) {
            $this->placeInMenu($record, (string) $request->input('menu_place', 'none'), trim((string) $request->input('menu_label', '')));
        }
    }

    private function placeInMenu(Page $page, string $place, string $label): void
    {
        $url = '/'.$page->path;
        if (str_starts_with($place, 'use:')) {
            MenuItem::query()->where('menu', 'main')->find((int) substr($place, 4))?->update(['url' => $url]);

            return;
        }
        if ($place !== 'top' && ! str_starts_with($place, 'under:')) {
            return; // "Not in the menu"
        }
        MenuItem::create([
            'menu' => 'main', 'label' => $label !== '' ? $label : $page->title, 'url' => $url, 'open_in_new_tab' => false, 'is_active' => true,
            'parent_id' => str_starts_with($place, 'under:') ? (int) substr($place, 6) : null,
            'sort_order' => (int) MenuItem::max('sort_order') + 1, // the end of the menu; dragging in Menu changes it later
        ]);
    }

    /**
     * What "Show in menu" offers, in the order of the menu: not in the menu, the top level, then every top-level item with
     * "under it" and (when it waits for a page) "use it", and below it its sub-menu items that wait for a page. Items that
     * wait for a page have no link, a link that is no address, or a link no page answers, so a menu made first can get its page.
     * The second list says how a row looks: main items bold, sub-menu items normal.
     *
     * @return array{0: array<string, string>, 1: array<string, string>} [value => text, value => main|sub|hidden]
     */
    private function menuPlaces(): array
    {
        $byParent = MenuItem::query()->where('menu', 'main')->where('is_active', true)->orderBy('sort_order')->get()->groupBy('parent_id');
        $pages = Page::query()->pluck('path')->map(fn ($path) => strtolower($path))->flip();

        $options = ['choose' => 'Choose...', 'none' => 'Not in the menu', 'top' => 'Main menu (top level)'];
        $tiers = ['choose' => 'hidden', 'top' => 'main'];
        foreach ($byParent[null] ?? [] as $item) {
            $options['under:'.$item->id] = 'Under “'.$item->label.'” (sub-menu)';
            $tiers['under:'.$item->id] = 'main';
            foreach ([$item, ...($byParent[$item->id] ?? [])] as $candidate) {
                if ($this->needsPage($candidate, $pages)) {
                    $now = trim((string) $candidate->url);
                    $options['use:'.$candidate->id] = 'Use the menu item “'.$candidate->label.'” ('.($now === '' ? 'it has no link yet' : "its link $now goes nowhere").')';
                    $tiers['use:'.$candidate->id] = $candidate->parent_id ? 'sub' : 'main';
                }
            }
        }

        return [$options, $tiers];
    }

    /** The choices that make a new menu item, so ask for its label. @return list<string> */
    private function menuChoicesWithALabel(): array
    {
        $parents = MenuItem::query()->where('menu', 'main')->where('is_active', true)->whereNull('parent_id')->pluck('id');

        return ['top', ...$parents->map(fn ($id) => 'under:'.$id)->all()];
    }

    /** A menu item that waits for its page: no link, a link that is no address, or a site address no page answers. @param  \Illuminate\Support\Collection<string, int>  $pages */
    private function needsPage(MenuItem $item, $pages): bool
    {
        $url = trim((string) $item->url);
        if ($url === '') {
            return true;
        }
        if (! str_starts_with($url, '/')) {
            return ! preg_match('#^(https?://|mailto:|tel:|\#)#i', $url); // "arafat" is neither an address nor a web link
        }
        $address = MenuItem::addressOf($url);

        return $address !== '' && ! isset($pages[$address]) && ! in_array(Str::before($address, '/'), self::RESERVED, true) && ! in_array($address, self::REDIRECTED, true);
    }

    /** The edit form line "In the menu". */
    private function menuState(?Model $page): string
    {
        if (! $page instanceof Page) {
            return '';
        }
        $items = MenuItem::query()->where('menu', 'main')->with('parent')->get()->filter(fn (MenuItem $item) => MenuItem::addressOf($item->url) === strtolower($page->path));
        if ($items->isEmpty()) {
            return 'Not in the menu yet. Add an item in Menu with the link /'.$page->path.'.';
        }

        return $items->map(fn (MenuItem $item) => 'Yes: “'.$item->label.'”'.($item->parent ? ' under “'.$item->parent->label.'”' : '').($item->is_active ? '' : ' (switched off)'))->implode('; ').'. Change it in Menu.';
    }

    /** @param  array<string, mixed>  $data */
    private function needSections(array $data): void
    {
        if (empty($data['blocks'])) {
            throw ValidationException::withMessages(['blocks' => 'Add at least one section. A page with no sections is not shown on the website.']);
        }
        if (! collect($data['blocks'])->contains(fn ($block) => ! filter_var($block['data']['is_hidden'] ?? false, FILTER_VALIDATE_BOOLEAN))) {
            throw ValidationException::withMessages(['blocks' => 'Every section is switched off (“Hide this section on the website”), so the page would show “not found”. Show at least one section.']);
        }
    }

    /** The groups a new page can go in: the top level, and every group the existing pages already have (about-us, contact ...). @return array<string, string> */
    private function groups(): array
    {
        $groups = ['top' => 'Nothing, just /your-page'];
        $found = Page::query()->where('path', 'like', '%/%')->pluck('path')->map(fn (string $path) => Str::before($path, '/'))->unique()->sort();
        foreach ($found as $group) {
            $groups[$group] = Str::headline($group)." (/{$group}/your-page)";
        }

        return $groups;
    }

    /** The group a value of the picker stands for: null for the top level, nothing else for a name that is not offered. */
    private function groupOf(string $value): ?string
    {
        return $value !== 'top' && isset($this->groups()[$value]) ? $value : null;
    }

    /** The live line "Address on the website": where the page will be (or is). */
    private function addressText(?Model $page, array $state): string
    {
        $base = rtrim((string) config('services.frontend.url'), '/');
        if ($page && ! self::isCustom($page)) {
            return $base.'/'.$page->path; // built-in: its address is fixed
        }
        $slug = trim((string) ($state['slug'] ?? $page?->slug ?? ''));
        $group = $page ? (str_contains($page->path, '/') ? Str::beforeLast($page->path, '/') : null) : $this->groupOf((string) ($state['parent_path'] ?? 'top'));

        return $base.'/'.($group ? $group.'/' : '').($slug !== '' ? $slug : 'your-page');
    }

    /** The checks of the web address of a page made here: letters/numbers/dashes, not an address the website uses, not taken. */
    private function addressRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $page = ($id = request()->route('record')) ? Page::find($id) : null;
            if ($page && ! self::isCustom($page)) {
                return; // built-in pages keep working as they always did
            }
            $slug = (string) $value;
            if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
                $fail('Use small letters, numbers and single dashes only, for example privacy-policy.');

                return;
            }
            $group = $page ? (str_contains($page->path, '/') ? Str::beforeLast($page->path, '/') : null) : $this->groupOf((string) request()->input('parent_path', 'top'));
            $path = ($group ? $group.'/' : '').$slug;
            if (in_array(Str::before($path, '/'), self::RESERVED, true) || in_array($path, self::REDIRECTED, true)) {
                $fail("/{$path} is used by the website itself. Choose another web address.");

                return;
            }
            $taken = Page::query()->whereRaw('lower(path) = ?', [$path])->when($page, fn ($q) => $q->whereKeyNot($page->getKey()))->exists();
            if ($taken) {
                $fail("There is already a page at /{$path}. Choose another web address.");
            }
        };
    }

    /** Blocks in the shape the admin and the API use: [{id, type, data}]. */
    private function isCanonical(mixed $blocks): bool
    {
        if (! is_array($blocks) || $blocks === []) {
            return false;
        }
        $first = reset($blocks);

        return is_array($first) && isset($first['type']) && (isset($first['data']) || array_key_exists('data', $first));
    }
}
