@php
    use App\Admin\Form\Schema;

    $items = is_array($value) ? $value : [];
    $simple = (bool) $field->get('simple');
    $max = $field->get('maxItems');
    $min = (int) $field->get('minItems', 0);
    $d = $depth;
@endphp
<div class="collection collection-repeater {{ $simple ? 'is-simple' : '' }}" data-collection="repeater" data-depth="{{ $d }}"
     data-min="{{ $min }}" @if ($max) data-max="{{ $max }}" @endif @if ($field->get('grid')) style="--grid: {{ $field->get('grid') }}" data-grid @endif>
    <div class="items" data-items>
        @foreach ($items as $key => $item)
            @php $seg = is_int($key) ? 'i'.$key : (string) $key; @endphp
            @include('admin.form.item', [
                'collection' => $field, 'itemSeg' => $seg, 'itemPrefix' => $name.'['.$seg.']', 'itemKey' => $errorKey.'.'.$seg,
                'itemValues' => is_array($item) ? $item : [], 'itemDepth' => $d + 1, 'startCollapsed' => (bool) $field->get('collapsed'),
            ])
        @endforeach
    </div>
    <div class="collection-foot">
        <button type="button" class="btn btn-sm" data-add><x-admin.icon name="plus"/> {{ $field->get('addLabel', 'Add item') }}</button>
    </div>
    <template data-template>
        @include('admin.form.item', [
            'collection' => $field, 'itemSeg' => '__I'.$d.'__', 'itemPrefix' => $name.'[__I'.$d.'__]', 'itemKey' => '__none__',
            'itemValues' => Schema::defaults($field->children, 'create'), 'itemDepth' => $d + 1, 'startCollapsed' => false,
        ])
    </template>
</div>
