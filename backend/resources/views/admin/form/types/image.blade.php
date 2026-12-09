@php use App\Admin\Support\Files; $url = Files::url($value); @endphp
<div class="upload" data-upload data-kind="image" data-directory="{{ $field->get('directory') }}" data-max-kb="{{ $field->get('maxKb') }}" data-accept="image/*">
    <input type="hidden" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}" data-upload-input>
    <div class="upload-preview" data-upload-preview>@if ($url)<img src="{{ $url }}" alt="">@endif</div>
    <div class="upload-actions">
        <button type="button" class="btn btn-sm" data-upload-pick><x-admin.icon name="upload"/> <span data-upload-pick-label>{{ $url ? 'Replace image' : 'Choose image' }}</span></button>
        <button type="button" class="btn btn-sm btn-ghost" data-upload-clear @unless ($url) hidden @endunless>Remove</button>
        <span class="upload-status" data-upload-status></span>
        <input type="file" accept="image/*" hidden data-upload-file>
    </div>
</div>
