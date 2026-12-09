@php
    use App\Admin\Form\Schema;

    $items = is_array($value) ? $value : [];
    $blocks = $field->get('blocks', []);
    $d = $depth;
@endphp
<div class="collection collection-builder" data-collection="builder" data-depth="{{ $d }}">
    <div class="items" data-items>
        @foreach ($items as $key => $item)
            @php
                $block = Schema::block($field, is_array($item) ? ($item['type'] ?? null) : null);
                $seg = is_int($key) ? 'i'.$key : (string) $key;
            @endphp
            @continue(! $block)
            @include('admin.form.block', [
                'collection' => $field, 'block' => $block, 'itemSeg' => $seg, 'itemPrefix' => $name.'['.$seg.']', 'itemKey' => $errorKey.'.'.$seg,
                'itemValues' => $item, 'itemDepth' => $d + 1, 'startCollapsed' => (bool) $field->get('collapsed'),
            ])
        @endforeach
    </div>
    <div class="collection-empty" data-empty @if ($items) hidden @endif>No sections yet.</div>
    <div class="collection-foot">
        <details class="menu add-menu">
            <summary class="btn btn-sm"><x-admin.icon name="plus"/> {{ $field->get('addLabel', 'Add section') }}</summary>
            <div class="menu-panel">
                @foreach ($blocks as $block)
                    <button type="button" class="menu-item" data-add-block="{{ $block->type }}" @if ($block->max) data-block-max="{{ $block->max }}" @endif>
                        @if ($block->icon)<x-admin.icon :name="$block->icon"/>@endif {{ $block->label }}
                    </button>
                @endforeach
            </div>
        </details>
    </div>
    @foreach ($blocks as $block)
        <template data-template data-type="{{ $block->type }}">
            @include('admin.form.block', [
                'collection' => $field, 'block' => $block, 'itemSeg' => '__I'.$d.'__', 'itemPrefix' => $name.'[__I'.$d.'__]', 'itemKey' => '__none__',
                'itemValues' => ['id' => '', 'type' => $block->type, 'data' => Schema::defaults($block->schema, 'create')], 'itemDepth' => $d + 1, 'startCollapsed' => false,
            ])
        </template>
    @endforeach
</div>
