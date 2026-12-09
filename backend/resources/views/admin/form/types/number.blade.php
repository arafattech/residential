<input class="input @if($error) is-invalid @endif" type="number" id="{{ $id }}" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}"
       @if ($field->minValue !== null) min="{{ $field->minValue }}" @endif
       @if ($field->maxValue !== null) max="{{ $field->maxValue }}" @endif
       step="{{ $field->get('step', 'any') }}"
       @if ($field->placeholder) placeholder="{{ $field->placeholder }}" @endif
       @if ($field->readonly) readonly @endif>
