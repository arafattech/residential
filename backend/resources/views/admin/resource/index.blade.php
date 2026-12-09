@extends('admin.layouts.app')
@section('title', $resource->navLabel())

@section('content')
@php
    use App\Admin\Support\Files;
    use App\Admin\Form\Schema;

    $user = auth()->user();
    $columns = $resource->visibleColumns();
    $filters = $resource->visibleFilters();
    $bulkActions = collect($resource->bulkActions())->filter(fn ($b) => $b->isVisible())->values();
    $canCreate = $resource->canCreate($user);
    $canEdit = $resource->canEdit($user);
    $canBulkDelete = $resource->canBulkDelete($user);
    $selectable = $canBulkDelete || $bulkActions->isNotEmpty();
    $paginated = $records instanceof \Illuminate\Contracts\Pagination\Paginator;
    $sort = (string) request('sort', '');
    $dir = strtolower((string) request('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
    $activeFilters = collect($filters)->filter(fn ($f) => $f->isActive(request('filters.'.$f->name)))->count();
    $toggleable = collect($columns)->filter(fn ($c) => $c->toggleable)->values();
    $searchable = collect($columns)->contains(fn ($c) => $c->searchable);
    $reorderOn = $reordering ?? false;
    $total = $paginated ? $records->total() : $records->count();
@endphp

<div class="page-head">
    <div>
        <h1 class="page-title">{{ $resource->navLabel() }}</h1>
    </div>
    <div class="page-actions">
        @foreach ($resource->listActions() as $action)
            @continue(! $action->isVisible())
            @include('admin.partials.action', ['action' => $action])
        @endforeach
        @if ($resource->reorderColumn() && $canEdit)
            @if ($reorderOn)
                <a class="btn" href="{{ $resource->url('index') }}"><x-admin.icon name="check"/> Done reordering</a>
            @else
                <a class="btn" href="{{ $resource->url('index', null, ['reorder' => 1]) }}"><x-admin.icon name="grip"/> Reorder</a>
            @endif
        @endif
        @if ($canCreate)
            <a class="btn btn-primary" href="{{ $resource->url('create') }}"><x-admin.icon name="plus"/> New {{ $resource->label() }}</a>
        @endif
    </div>
</div>

<div class="card list-card" data-list data-resource="{{ $resource->slug() }}"
     data-reorder-url="{{ $reorderOn ? $resource->url('reorder') : '' }}"
     data-toggle-url="{{ $resource->url('index') }}">

    @unless ($reorderOn)
        <form method="GET" action="{{ $resource->url('index') }}" class="list-tools" data-filter-form>
            @if ($searchable)
                <div class="search">
                    <x-admin.icon name="search"/>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search" aria-label="Search" data-search>
                </div>
            @endif
            @if (request()->filled('sort'))
                <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="dir" value="{{ $dir }}">
            @endif
            @if ($perPage)
                <input type="hidden" name="per_page" value="{{ $perPage }}">
            @endif

            <div class="list-tools-right">
                @if ($filters)
                    <details class="menu filter-menu" @if($activeFilters) open @endif>
                        <summary class="btn"><x-admin.icon name="filter"/> Filters @if($activeFilters)<span class="count-pill">{{ $activeFilters }}</span>@endif</summary>
                        <div class="menu-panel filter-panel">
                            @foreach ($filters as $f)
                                <div class="filter">
                                    @if ($f->type === 'toggle')
                                        <label class="check"><input type="checkbox" name="filters[{{ $f->name }}]" value="1" @checked(request('filters.'.$f->name)) data-autosubmit> {{ $f->labelText() }}</label>
                                    @elseif ($f->type === 'daterange')
                                        <span class="label">{{ $f->labelText() }}</span>
                                        <div class="range">
                                            <input class="input" type="date" name="filters[{{ $f->name }}][from]" value="{{ request('filters.'.$f->name.'.from') }}" data-autosubmit aria-label="{{ $f->labelText() }} from">
                                            <span>to</span>
                                            <input class="input" type="date" name="filters[{{ $f->name }}][until]" value="{{ request('filters.'.$f->name.'.until') }}" data-autosubmit aria-label="{{ $f->labelText() }} until">
                                        </div>
                                    @else
                                        <label class="label" for="flt-{{ $f->name }}">{{ $f->labelText() }}</label>
                                        @if ($f->multiple)
                                            <div class="checks">
                                                @foreach ($f->optionList() as $k => $label)
                                                    <label class="check"><input type="checkbox" name="filters[{{ $f->name }}][]" value="{{ $k }}" @checked(in_array((string) $k, array_map('strval', (array) request('filters.'.$f->name)), true)) data-autosubmit> {{ $label }}</label>
                                                @endforeach
                                            </div>
                                        @else
                                            <select class="input" id="flt-{{ $f->name }}" name="filters[{{ $f->name }}]" data-autosubmit>
                                                <option value="">All</option>
                                                @foreach ($f->optionList() as $k => $label)
                                                    <option value="{{ $k }}" @selected((string) request('filters.'.$f->name) === (string) $k)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                    @endif
                                </div>
                            @endforeach
                            @if ($activeFilters)
                                <a class="link-btn" href="{{ $resource->url('index', null, array_filter(['search' => request('search'), 'sort' => $sort ?: null, 'dir' => $sort ? $dir : null])) }}">Reset filters</a>
                            @endif
                        </div>
                    </details>
                @endif

                @if ($toggleable->isNotEmpty())
                    <details class="menu columns-menu">
                        <summary class="btn btn-icon" title="Show or hide columns"><x-admin.icon name="columns"/></summary>
                        <div class="menu-panel">
                            @foreach ($toggleable as $c)
                                <label class="check"><input type="checkbox" data-col-toggle="{{ $c->name }}" @checked(! $c->hiddenByDefault)> {{ $c->labelText() }}</label>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
        </form>
    @endunless

    @if ($selectable && ! $reorderOn)
        <div class="bulk-bar" data-bulk-bar hidden>
            <span class="bulk-count"><strong data-bulk-count>0</strong> selected</span>
            @foreach ($bulkActions as $b)
                <form method="POST" action="{{ route($b->routeName) }}" class="bulk-form" data-bulk>
                    @csrf
                    <div data-bulk-ids></div>
                    @if ($b->optionList())
                        <select class="input input-sm" name="{{ $b->field }}" required aria-label="{{ $b->fieldLabel }}">
                            <option value="">{{ $b->fieldLabel }}…</option>
                            @foreach ($b->optionList() as $k => $label)
                                <option value="{{ $k }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                    <button type="submit" class="btn btn-sm">@if($b->icon)<x-admin.icon :name="$b->icon"/>@endif {{ $b->label }}</button>
                </form>
            @endforeach
            @if ($canBulkDelete)
                <form method="POST" action="{{ $resource->url('bulk-delete') }}" class="bulk-form" data-bulk
                      data-confirm
                      data-confirm-title="{{ __('admin.confirm.bulk_delete_title', ['labels' => $resource->plural()]) }}"
                      data-confirm-text="{{ __('admin.confirm.bulk_delete_text') }}"
                      data-confirm-button="{{ __('admin.confirm.delete_button') }}" data-confirm-danger>
                    @csrf
                    <div data-bulk-ids></div>
                    <button type="submit" class="btn btn-sm btn-danger"><x-admin.icon name="trash"/> Delete selected</button>
                </form>
            @endif
        </div>
    @endif

    @if ($reorderOn)
        <p class="reorder-note"><x-admin.icon name="info"/> Drag the rows by the handle into the order you want. It is saved as soon as you drop a row.</p>
    @endif

    @if ($total === 0)
        <div class="empty">
            <x-admin.icon :name="$resource->icon()"/>
            <h3>No {{ $resource->plural() }} found</h3>
            <p>@if (request()->hasAny(['search', 'filters'])) Try a different search or reset the filters. @elseif ($canCreate) Create the first one to get started. @endif</p>
            @if ($canCreate && ! request()->hasAny(['search', 'filters']))
                <a class="btn btn-primary" href="{{ $resource->url('create') }}"><x-admin.icon name="plus"/> New {{ $resource->label() }}</a>
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="table" data-table>
                <thead>
                    <tr>
                        @if ($reorderOn)<th class="col-grip"></th>@endif
                        @if ($selectable && ! $reorderOn)
                            <th class="col-check"><input type="checkbox" data-select-all aria-label="Select all"></th>
                        @endif
                        @foreach ($columns as $c)
                            <th data-col="{{ $c->name }}" @if($c->hiddenByDefault) hidden @endif @if($c->width) style="width: {{ $c->width }}" @endif>
                                @if ($c->sortable && ! $reorderOn)
                                    @php $next = ($sort === $c->name && $dir === 'asc') ? 'desc' : 'asc'; @endphp
                                    <a class="sort {{ $sort === $c->name ? 'is-sorted' : '' }}" href="{{ request()->fullUrlWithQuery(['sort' => $c->name, 'dir' => $next, 'page' => null]) }}">
                                        {{ $c->labelText() }}
                                        <x-admin.icon :name="$sort === $c->name ? ($dir === 'asc' ? 'arrow-up' : 'arrow-down') : 'chevron-down'"/>
                                    </a>
                                @else
                                    {{ $c->labelText() }}
                                @endif
                            </th>
                        @endforeach
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody @if($reorderOn) data-sortable-rows @endif>
                    @foreach ($records as $record)
                        @php $editUrl = $canEdit && $resource->canEdit($user, $record) ? $resource->url('edit', $record) : null; @endphp
                        <tr data-id="{{ $record->getKey() }}" @if($editUrl && ! $reorderOn) data-href="{{ $editUrl }}" class="is-link" @endif>
                            @if ($reorderOn)
                                <td class="col-grip"><span class="grip" data-grip title="Drag to reorder"><x-admin.icon name="grip"/></span></td>
                            @endif
                            @if ($selectable && ! $reorderOn)
                                <td class="col-check"><input type="checkbox" value="{{ $record->getKey() }}" data-select-row aria-label="Select row"></td>
                            @endif
                            @foreach ($columns as $c)
                                <td data-col="{{ $c->name }}" @if($c->hiddenByDefault) hidden @endif>
                                    @include('admin.resource.cell', ['c' => $c, 'record' => $record, 'canEditRow' => (bool) $editUrl])
                                </td>
                            @endforeach
                            <td class="col-actions">
                                <div class="row-actions">
                                    @if ($editUrl && ! $reorderOn)
                                        <a class="icon-btn" href="{{ $editUrl }}" title="Edit"><x-admin.icon name="pencil"/></a>
                                    @endif
                                    @if ($resource->rowDelete() && $resource->canDelete($user, $record) && ! $reorderOn)
                                        <x-admin.delete :url="$resource->url('destroy', $record)" :label="$resource->label()" compact/>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($paginated && ! $reorderOn)
            <div class="list-foot">
                <span class="muted">Showing {{ $records->firstItem() }} to {{ $records->lastItem() }} of {{ $records->total() }}</span>
                {{ $records->onEachSide(1)->links('admin.partials.pagination') }}
                @if ($sizes && count($sizes) > 1)
                    <form method="GET" action="{{ $resource->url('index') }}" class="per-page">
                        @foreach (request()->except(['per_page', 'page']) as $k => $v)
                            @if (is_array($v))
                                @foreach (\Illuminate\Support\Arr::dot([$k => $v]) as $dk => $dv)
                                    @php $parts = explode('.', $dk); $nm = array_shift($parts).implode('', array_map(fn ($p) => '['.$p.']', $parts)); @endphp
                                    <input type="hidden" name="{{ $nm }}" value="{{ $dv }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <label>Per page
                            <select class="input input-sm" name="per_page" data-autosubmit>
                                @foreach ($sizes as $s)
                                    <option value="{{ $s }}" @selected($perPage === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                        </label>
                    </form>
                @endif
            </div>
        @endif
    @endif
</div>

@if ($resource->indexFooterView())
    @include($resource->indexFooterView(), ['resource' => $resource] + $resource->indexFooterData())
@endif
@endsection
