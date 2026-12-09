{{-- One section of a builder. Needs $collection (the builder field), $block, $itemSeg, $itemPrefix, $itemKey, $itemValues, $itemDepth. $startCollapsed: shown folded (sections that already exist; a new one starts open). --}}
<div @class(['item', 'block', 'is-collapsed' => $startCollapsed ?? false]) data-item data-block-type="{{ $block->type }}" @if ($block->max) data-block-max="{{ $block->max }}" @endif data-prefix="{{ $itemPrefix }}" data-seg="{{ $itemSeg }}">
    <input type="hidden" name="{{ $itemPrefix }}[type]" value="{{ $block->type }}">
    <input type="hidden" name="{{ $itemPrefix }}[id]" value="{{ is_scalar($itemValues['id'] ?? null) ? $itemValues['id'] : '' }}">
    <div class="item-head">
        @if ($collection->get('reorderable'))<span class="grip" data-grip title="Drag to reorder"><x-admin.icon name="grip"/></span>@endif
        <button type="button" class="item-title-btn" data-collapse>
            <x-admin.icon name="chevron-down"/>
            @if ($block->icon)<x-admin.icon :name="$block->icon" class="block-icon"/>@endif
            <span class="block-label">{{ $block->label }}</span>
            <span class="item-title" data-item-title></span>
        </button>
        <span class="item-tools">
            @if ($collection->get('reorderable'))
                <button type="button" class="icon-btn" data-move="up" title="Move up"><x-admin.icon name="arrow-up"/></button>
                <button type="button" class="icon-btn" data-move="down" title="Move down"><x-admin.icon name="arrow-down"/></button>
            @endif
            @if ($collection->get('cloneable') && ($block->max === null || $block->max > 1))
                <button type="button" class="icon-btn" data-clone title="Duplicate"><x-admin.icon name="copy"/></button>
            @endif
            <button type="button" class="icon-btn icon-btn-danger" data-remove title="Remove section"><x-admin.icon name="trash"/></button>
        </span>
    </div>
    <div class="item-body">
        @include('admin.form.fields', [
            'fields' => $block->schema, 'values' => is_array($itemValues['data'] ?? null) ? $itemValues['data'] : [], 'prefix' => $itemPrefix.'[data]',
            'keyPrefix' => $itemKey.'.data', 'depth' => $itemDepth, 'record' => null, 'operation' => 'edit', 'columns' => $block->columns, 'startCollapsed' => false,
            'titleField' => $collection->get('itemLabel'),
        ])
    </div>
</div>
