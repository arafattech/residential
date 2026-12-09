@php use App\Admin\Support\Files; $paths = array_values(array_filter((array) $value, 'is_string')); @endphp
<div class="upload upload-multi" data-upload-multi data-kind="image" data-directory="{{ $field->get('directory') }}" data-max-kb="{{ $field->get('maxKb') }}" data-name="{{ $name }}[]">
    <div class="thumb-grid" data-thumbs>
        @foreach ($paths as $p)
            <div class="thumb-item" data-thumb draggable="false">
                <input type="hidden" name="{{ $name }}[]" value="{{ $p }}">
                <img src="{{ Files::url($p) }}" alt="" loading="lazy">
                <button type="button" class="thumb-remove" data-thumb-remove title="Remove"><x-admin.icon name="x"/></button>
                <span class="grip thumb-grip" data-grip title="Drag to reorder"><x-admin.icon name="grip"/></span>
            </div>
        @endforeach
    </div>
    <div class="upload-actions">
        <button type="button" class="btn btn-sm" data-upload-pick><x-admin.icon name="upload"/> Add images</button>
        <span class="upload-status" data-upload-status></span>
        <input type="file" accept="image/*" multiple hidden data-upload-file>
    </div>
</div>
