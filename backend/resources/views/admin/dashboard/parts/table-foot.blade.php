{{-- Under a table widget: which rows are shown, previous / next, and how many rows per page. Needs $d['rows'] (a paginator) and $d['widget']. --}}
@php
    $rows = $d['rows'];
    $w = $d['widget'];
    // everything else in the address stays as it is, so the other tables and the period do not change
    $keep = collect(request()->except([$w->param('per'), $w->param('page')]))->filter(fn ($v) => is_string($v));
@endphp
@if ($rows->total() > 0)
    <div class="list-foot dash-foot">
        <span class="muted">Showing {{ $rows->firstItem() }} to {{ $rows->lastItem() }} of {{ number_format($rows->total()) }}</span>
        @if ($rows->hasPages())
            <nav class="pager" aria-label="{{ $d['title'] }}">
                @if ($rows->onFirstPage())
                    <span class="pager-btn is-disabled" aria-hidden="true"><x-admin.icon name="chevron-left"/></span>
                @else
                    <a class="pager-btn" href="{{ $rows->previousPageUrl() }}" rel="prev" title="Previous page" aria-label="Previous page"><x-admin.icon name="chevron-left"/></a>
                @endif
                <span class="muted dash-pager-text">Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
                @if ($rows->hasMorePages())
                    <a class="pager-btn" href="{{ $rows->nextPageUrl() }}" rel="next" title="Next page" aria-label="Next page"><x-admin.icon name="chevron-right"/></a>
                @else
                    <span class="pager-btn is-disabled" aria-hidden="true"><x-admin.icon name="chevron-right"/></span>
                @endif
            </nav>
        @endif
        @if (count($w->perPageOptions()) > 1)
            <form method="GET" action="{{ route('admin.dashboard') }}" class="per-page">
                @foreach ($keep as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <label>Per page
                    <select class="input input-sm" name="{{ $w->param('per') }}" data-autosubmit>
                        @foreach ($w->perPageOptions() as $size)
                            <option value="{{ $size }}" @selected($rows->perPage() === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
        @endif
    </div>
@endif
