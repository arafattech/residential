<?php

namespace App\Admin\Dashboard;

use App\Models\User;

/**
 * Finds the widgets of the dashboard (every class in app/Admin/Dashboard/Widgets) and picks those a person may see.
 */
final class Dashboard
{
    /** @return list<Widget> */
    public function all(): array
    {
        $widgets = [];
        foreach (glob(app_path('Admin/Dashboard/Widgets/*.php')) ?: [] as $file) {
            $class = 'App\\Admin\\Dashboard\\Widgets\\'.basename($file, '.php');
            if (class_exists($class) && ! (new \ReflectionClass($class))->isAbstract()) {
                $widgets[] = new $class;
            }
        }
        usort($widgets, fn (Widget $a, Widget $b) => [$a->sort(), $a->key()] <=> [$b->sort(), $b->key()]);

        return $widgets;
    }

    /** @return list<Widget> the widgets this person may see, in page order */
    public function widgetsFor(?User $user): array
    {
        return array_values(array_filter($this->all(), fn (Widget $w) => $w->visibleTo($user)));
    }
}
