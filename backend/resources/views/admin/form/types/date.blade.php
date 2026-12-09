<input class="input @if($error) is-invalid @endif" type="date" id="{{ $id }}" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}" @if ($field->readonly) readonly @endif>
