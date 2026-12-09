<label class="switch switch-field" for="{{ $id }}">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" @checked((bool) $value) @if ($field->readonly) disabled @endif>
    <span class="switch-ui"></span>
    <span class="switch-label">{{ $field->labelText() }}</span>
</label>
