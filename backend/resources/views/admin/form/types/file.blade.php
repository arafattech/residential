@php use App\Admin\Support\Files; $url = Files::url($value); @endphp
<div class="upload" data-upload data-kind="{{ $field->get('kind', 'file') }}" data-directory="{{ $field->get('directory') }}" data-max-kb="{{ $field->get('maxKb') }}" data-accept="{{ implode(',', $field->get('accept', [])) }}">
    <input type="hidden" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}" data-upload-input>
    <div class="upload-preview" data-upload-preview>@if ($url && Files::isImage($value))<img src="{{ $url }}" alt="">@elseif ($url && $field->get('kind') === 'document')<a class="file-chip" href="{{ $url }}" target="_blank" rel="noopener" title="{{ basename($value) }}">View uploaded PDF</a>@elseif ($url)<span class="file-chip">{{ basename($value) }}</span>@endif</div>
    <div class="upload-actions">
        <button type="button" class="btn btn-sm" data-upload-pick><x-admin.icon name="upload"/> <span data-upload-pick-label>{{ $url ? 'Replace file' : 'Choose file' }}</span></button>
        <button type="button" class="btn btn-sm btn-ghost" data-upload-clear @unless ($url) hidden @endunless>Remove</button>
        <span class="upload-status" data-upload-status></span>
        <input type="file" accept="{{ implode(',', $field->get('accept', [])) }}" hidden data-upload-file>
    </div>
</div>
