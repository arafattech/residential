{{-- One item of a repeater. Needs $collection (the repeater field), $itemSeg, $itemPrefix, $itemKey, $itemValues, $itemDepth. $startCollapsed: shown folded (items that already exist; a new one starts open). --}}
@php
    $simple = (bool) $collection->get('simple');
    $titleName = $collection->get('itemLabel');
@endphp
<div @class(['item', 'item-simple' => $simple, 'is-collapsed' => ($startCollapsed ?? false) && ! $simple]) data-item data-prefix="{{ $itemPrefix }}" data-seg="{{ $itemSeg }}">
    @if ($simple)
        <div class="item-simple-row">
            @if ($collection->get('reorderable'))<span class="grip" data-grip title="Drag to reorder"><x-admin.icon name="grip"/></span>@endif
            <div class="item-simple-field">
                @include('admin.form.fields', [
                    'fields' => $collection->children, 'values' => $itemValues, 'prefix' => $itemPrefix, 'keyPrefix' => $itemKey,
                    'depth' => $itemDepth, 'record' => null, 'operation' => 'edit', 'columns' => 1, 'titleField' => null, 'startCollapsed' => false,
                ])
            </div>
            <button type="button" class="icon-btn icon-btn-danger" data-remove title="Remove"><x-admin.icon name="trash"/></button>
        </div>
    @else
        <div class="item-head">
            @if ($collection->get('reorderable'))<span class="grip" data-grip title="Drag to reorder"><x-admin.icon name="grip"/></span>@endif
            <button type="button" class="item-title-btn" data-collapse>
                <x-admin.icon name="chevron-down"/>
                <span class="item-title" data-item-title data-fallback="{{ $collection->get('itemName', 'Item') }}"></span>
            </button>
            <span class="item-tools">
                @if ($collection->get('reorderable'))
                    <button type="button" class="icon-btn" data-move="up" title="Move up"><x-admin.icon name="arrow-up"/></button>
                    <button type="button" class="icon-btn" data-move="down" title="Move down"><x-admin.icon name="arrow-down"/></button>
                @endif
                @if ($collection->get('cloneable'))
                    <button type="button" class="icon-btn" data-clone title="Duplicate"><x-admin.icon name="copy"/></button>
                @endif
                <button type="button" class="icon-btn icon-btn-danger" data-remove title="Remove"><x-admin.icon name="trash"/></button>
            </span>
        </div>
        <div class="item-body">
            @include('admin.form.fields', [
                'fields' => $collection->children, 'values' => $itemValues, 'prefix' => $itemPrefix, 'keyPrefix' => $itemKey,
                'depth' => $itemDepth, 'record' => null, 'operation' => 'edit', 'columns' => $collection->get('columns', 1), 'startCollapsed' => false,
                'titleField' => $titleName,
            ])
        </div>
    @endif
</div>
