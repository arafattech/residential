<?php

namespace App\Admin\Dashboard;

use App\Admin\Access;
use App\Admin\Support\DashboardRange;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Str;

/**
 * One block of the dashboard. A widget says who may see it and what its numbers are; its HTML is the Blade partial
 * resources/views/admin/dashboard/<key>.blade.php (key = the class name in kebab case: LeadStats -> lead-stats).
 *
 * Adding a widget = one class in app/Admin/Dashboard/Widgets + one partial. Nothing else to register (see Dashboard).
 */
abstract class Widget
{
    /** Place on the page, lowest first. */
    protected int $sort = 100;

    /** How much of the row it takes: full, twothirds, half or third. */
    protected string $span = 'full';

    abstract public function visibleTo(?User $user): bool;

    /**
     * Everything the partial needs. It always contains 'title'.
     *
     * @return array<string, mixed>
     */
    abstract public function data(DashboardRange $range, ?User $user): array;

    public function key(): string
    {
        return Str::kebab(class_basename($this));
    }

    public function sort(): int
    {
        return $this->sort;
    }

    public function span(): string
    {
        return $this->span;
    }

    public function view(): string
    {
        return 'admin.dashboard.'.$this->key();
    }

    /** The site-wide numbers (not tied to one resource) are for roles that were given them. */
    protected function seesOverview(?User $user): bool
    {
        return Access::can($user, 'dashboard.overview');
    }

    /**
     * Several counts of one table in ONE query: [name => [sql condition or null for "all rows", bindings]].
     *
     * @param  array<string, array{0: ?string, 1: array}>  $conditions
     * @return array<string, int>
     */
    protected function counts(EloquentBuilder $query, array $conditions): array
    {
        $grammar = $query->getQuery()->getGrammar();
        $select = [];
        $bindings = [];
        foreach ($conditions as $name => [$sql, $bind]) {
            // the name is quoted: some words (before, open ...) are reserved in MySQL although SQLite accepts them
            $select[] = ($sql === null ? 'count(*)' : "count(case when {$sql} then 1 end)").' as '.$grammar->wrap($name);
            array_push($bindings, ...$bind);
        }
        $row = (array) $query->toBase()->selectRaw(implode(', ', $select), $bindings)->first();

        return array_map('intval', $row);
    }

    /**
     * How many rows fall in the chosen period, and in the period before it (null for "All time").
     *
     * @return array{0: int, 1: ?int}
     */
    protected function inPeriod(EloquentBuilder $query, string $column, DashboardRange $range, ?string $extra = null): array
    {
        $where = ($extra ? "{$extra} and " : '')."{$column} between ? and ?";
        $conditions = ['in_period' => [$where, $range->bounds()]];
        if ($previous = $range->previousBounds()) {
            $conditions['in_previous'] = [$where, $previous];
        }
        $c = $this->counts($query, $conditions);

        return [$c['in_period'], $c['in_previous'] ?? null];
    }
}
