<?php

namespace App\Models;

use App\Support\Frontend;
use Illuminate\Database\Eloquent\Model;

class ProjectStatus extends Model
{
    protected $table = 'project_statuses';

    protected $guarded = [];

    /** These three have their own pages (/projects/ongoing ...). Any other status is reached with /projects?status=slug. */
    private const OWN_PAGES = ['ongoing', 'upcoming', 'completed'];

    protected static function booted(): void
    {
        // The status name shows in the project filters and on the project cards, and a status is a link in the
        // "Projects" part of the site menu: keep the website and the menu in step with the admin.
        static::saved(function (self $s) {
            $s->syncMenu();
            Frontend::revalidate(['projects']);
            Frontend::layoutChanged();
        });
        static::deleted(function (self $s) {
            $s->menuItems($s->slug)->each->delete();
            Frontend::revalidate(['projects']);
            Frontend::layoutChanged();
        });
    }

    public function projects()
    {
        return $this->hasMany(Project::class, 'status_id');
    }

    private function menuUrl(string $slug): string
    {
        return in_array($slug, self::OWN_PAGES, true) ? '/projects/'.$slug : '/projects?status='.$slug;
    }

    private function menuItems(string $slug)
    {
        $parent = MenuItem::where('menu', 'main')->whereNull('parent_id')->where('url', '/projects')->first();

        return $parent
            ? MenuItem::where('parent_id', $parent->id)->whereIn('url', ['/projects/'.$slug, '/projects?status='.$slug])->get()
            : collect();
    }

    /** New status: add it under Projects in the menu. Renamed: follow the new name (a label edited by hand is left alone). */
    public function syncMenu(): void
    {
        $parent = MenuItem::where('menu', 'main')->whereNull('parent_id')->where('url', '/projects')->first();
        if (! $parent) {
            return;
        }
        $oldSlug = $this->getOriginal('slug') ?? $this->slug;
        $oldName = $this->getOriginal('name') ?? $this->name;
        $item = $this->menuItems($oldSlug)->first();

        if ($this->wasRecentlyCreated) {
            if (! $item) {
                MenuItem::create([
                    'menu' => 'main', 'parent_id' => $parent->id, 'label' => $this->name, 'url' => $this->menuUrl($this->slug),
                    'sort_order' => (int) MenuItem::where('parent_id', $parent->id)->max('sort_order') + 1, 'is_active' => true,
                ]);
            }

            return;
        }
        if ($item) {
            $item->label = $item->label === $oldName ? $this->name : $item->label;
            if (! in_array($oldSlug, self::OWN_PAGES, true)) {
                $item->url = $this->menuUrl($this->slug);
            }
            $item->save();
        }
    }
}
