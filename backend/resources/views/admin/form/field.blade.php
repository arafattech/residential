@php
    use App\Admin\Form\Schema;

    $type = $field->type;
    $layout = $field->isLayout();
    $name = $layout ? '' : Schema::inputName($prefix, $field->name);
    $errorKey = $layout ? '' : Schema::errorKey($keyPrefix, $field->name);
    $value = $layout ? null : data_get($values, $field->name);
    $id = $layout ? '' : 'f-'.trim(preg_replace('/[^A-Za-z0-9_]+/', '-', $name), '-');
    $error = $layout ? null : $errors->first($errorKey);
    $full = $layout || $field->span === 0 || in_array($type, ['repeater', 'builder', 'images', 'rich', 'permissions'], true);
    $style = $full ? 'grid-column: 1 / -1' : ($field->span > 1 ? 'grid-column: span '.$field->span : '');
    $titleSource = isset($titleField) && $titleField !== null && ! $layout && $field->name === $titleField;
@endphp
<div class="cell field field-{{ $layout ? 'layout' : $type }} {{ $error ? 'has-error' : '' }}"
     @if ($style) style="{{ $style }}" @endif
     @if ($type === 'hidden') hidden @endif
     @if ($field->showWhen) data-show-when='@json(['name' => Schema::inputName($prefix, $field->showWhen[0]), 'values' => $field->showWhen[1]])' @endif>
    @if ($layout)
        @include('admin.form.types.'.$type)
    @else
        @unless (in_array($type, ['toggle', 'hidden', 'repeater', 'builder', 'permissions'], true))
            <label class="label" for="{{ $id }}">{{ $field->labelText() }}@if ($field->required)<span class="req" title="Required">*</span>@endif</label>
        @endunless
        @if (in_array($type, ['repeater', 'builder', 'permissions'], true) && $field->label !== '')
            <div class="label">{{ $field->labelText() }}@if ($field->required)<span class="req">*</span>@endif</div>
        @endif
        @include('admin.form.types.'.$type)
        @if ($field->help)
            <p class="help">{{ $field->help }}</p>
        @endif
        @if ($error)
            <p class="error">{{ $error }}</p>
        @endif
    @endif
</div>
