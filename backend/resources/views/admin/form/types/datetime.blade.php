<input class="input @if($error) is-invalid @endif" type="datetime-local" id="{{ $id }}" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}" @if ($field->readonly) readonly @endif>
