@php
    $options = $field->optionList();
    $multiple = (bool) $field->get('multiple');
    $current = $multiple ? array_map('strval', (array) $value) : (string) ($value ?? '');
@endphp
@if ($multiple)
    <div class="checks" id="{{ $id }}">
        @foreach ($options as $k => $label)
            <label class="check"><input type="checkbox" name="{{ $name }}[]" value="{{ $k }}" @checked(in_array((string) $k, $current, true))> {{ $label }}</label>
        @endforeach
        @if (! $options)<span class="muted">Nothing to choose from yet.</span>@endif
    </div>
@else
    <select class="input @if($error) is-invalid @endif" id="{{ $id }}" name="{{ $name }}" @if ($field->readonly) disabled @endif>
        @unless ($field->get('noBlank'))
            <option value="">{{ $field->placeholder ?: 'Select…' }}</option>
        @endunless
        @foreach ($options as $k => $label)
            <option value="{{ $k }}" @selected((string) $k === $current)>{{ $label }}</option>
        @endforeach
    </select>
@endif
