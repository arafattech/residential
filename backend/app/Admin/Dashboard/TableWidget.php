<?php

namespace App\Admin\Dashboard;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

/**
 * A widget that is a table with a few rows per page (5 or 10) and links to the record's edit page. The page, the page
 * size and the search live in the address (?recent_leads_page=2&recent_leads_per=10&recent_leads_q=ali), so the
 * person can bookmark them and the tables of the page do not disturb each other.
 */
abstract class TableWidget extends Widget
{
    /** @var list<int> */
    protected array $perPageOptions = [5, 10];

    protected int $perPage = 5;

    /** Name of the address parameters: recent_leads -> recent_leads_page, recent_leads_per, recent_leads_q. */
    public function param(string $name): string
    {
        return str_replace('-', '_', $this->key()).'_'.$name;
    }

    /** @return list<int> */
    public function perPageOptions(): array
    {
        return $this->perPageOptions;
    }

    public function perPage(): int
    {
        $asked = (int) request()->query($this->param('per'));

        return in_array($asked, $this->perPageOptions, true) ? $asked : $this->perPage;
    }

    public function searchTerm(): string
    {
        return trim((string) request()->query($this->param('q'), ''));
    }

    public function paginate(Builder $query): LengthAwarePaginator
    {
        return $query->paginate($this->perPage(), ['*'], $this->param('page'))->withQueryString();
    }

    /**
     * Add `column LIKE %term%` that finds the text itself, not what % and _ would mean. The escape sign is named in
     * the query (`escape '!'`) because MySQL escapes with a backslash by default but SQLite has no default at all.
     */
    protected function whereContains(Builder $query, string $column, string $term): Builder
    {
        $wrapped = $query->getQuery()->getGrammar()->wrap($query->getModel()->qualifyColumn($column));
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->whereRaw("{$wrapped} like ? escape '!'", [$pattern]);
    }

    /** The edit page of a record of another resource (leads, job-applications). */
    protected function editUrl(string $slug, int|string $id): string
    {
        $name = "admin.{$slug}.edit";

        return Route::has($name) ? route($name, ['record' => $id]) : url("admin/{$slug}/{$id}/edit");
    }
}
