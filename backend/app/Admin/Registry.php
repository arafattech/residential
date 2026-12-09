<?php

namespace App\Admin;

use App\Admin\Http\Controllers\ResourceController;
use App\Admin\Http\Controllers\SiteSettingsController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Finds the resources (every *Resource.php in app/Admin/Resources), gives each its routes and builds the menu.
 * Adding a resource = adding one file; nothing else needs to be registered.
 */
class Registry
{
    /** Order of the groups in the menu. */
    public const GROUPS = ['CRM', 'Website', 'Careers', 'System'];

    /** @var array<string, resource> slug => resource */
    private array $resources = [];

    public function __construct()
    {
        foreach (glob(app_path('Admin/Resources/*Resource.php')) ?: [] as $file) {
            $class = 'App\\Admin\\Resources\\'.basename($file, '.php');
            if (class_exists($class) && ! (new \ReflectionClass($class))->isAbstract()) {
                $r = new $class;
                $this->resources[$r->slug()] = $r;
            }
        }
    }

    /** @return array<string, resource> */
    public function all(): array
    {
        return $this->resources;
    }

    public function get(string $slug): Resource
    {
        return $this->resources[$slug] ?? abort(404);
    }

    /** The resource a request is for. Its routes are named admin.<slug>.<action>, so the route name says which. */
    public function current(Request $request): Resource
    {
        return $this->get(explode('.', (string) $request->route()?->getName())[1] ?? '');
    }

    /** The routes every resource has. Called inside the signed-in admin route group. */
    public function registerRoutes(): void
    {
        foreach ($this->resources as $slug => $resource) {
            Route::prefix($slug)->name($slug.'.')->group(function () use ($resource) {
                Route::get('/', [ResourceController::class, 'index'])->name('index');
                Route::get('create', [ResourceController::class, 'create'])->name('create');
                Route::post('/', [ResourceController::class, 'store'])->name('store');
                Route::post('bulk-delete', [ResourceController::class, 'bulkDestroy'])->name('bulk-delete');
                Route::post('reorder', [ResourceController::class, 'reorder'])->name('reorder');
                Route::post('live/{name}', [ResourceController::class, 'live'])->name('live');
                $resource->routes();
                Route::get('{record}/edit', [ResourceController::class, 'edit'])->name('edit');
                Route::put('{record}', [ResourceController::class, 'update'])->name('update');
                Route::delete('{record}', [ResourceController::class, 'destroy'])->name('destroy');
                Route::post('{record}/toggle', [ResourceController::class, 'toggle'])->name('toggle');
            });
        }
    }

    /**
     * The menu for one person: groups of entries they may open.
     *
     * @return list<array{group: string, items: list<array{label: string, url: string, icon: string, slug: string, badge: ?string, badgeTitle: ?string}>}>
     */
    public function navigation(?User $user): array
    {
        $groups = [];
        foreach ($this->resources as $slug => $r) {
            if (! $r->canAccess($user)) {
                continue;
            }
            $groups[$r->group()][] = [
                'sort' => $r->sort(), 'label' => $r->navLabel(), 'url' => $r->url('index'), 'icon' => $r->icon(),
                'slug' => $slug, 'badge' => $r->navBadge($user), 'badgeTitle' => $r->navBadgeTitle(),
            ];
        }
        // pages that are not resources
        if ($user?->hasAnyRole(SiteSettingsController::ROLES)) {
            $groups['System'][] = [
                'sort' => 90, 'label' => 'Site settings', 'url' => route('admin.site-settings'), 'icon' => 'cog',
                'slug' => 'site-settings', 'badge' => null, 'badgeTitle' => null,
            ];
        }

        $out = [];
        foreach (array_unique(array_merge(self::GROUPS, array_keys($groups))) as $g) {
            if (empty($groups[$g])) {
                continue;
            }
            usort($groups[$g], fn ($a, $b) => [$a['sort'], $a['label']] <=> [$b['sort'], $b['label']]);
            $out[] = ['group' => $g, 'items' => $groups[$g]];
        }

        return $out;
    }
}
