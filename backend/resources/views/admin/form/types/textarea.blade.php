<textarea class="input @if($error) is-invalid @endif" id="{{ $id }}" name="{{ $name }}" rows="{{ $field->get('rows', 3) }}"
          @if ($field->placeholder) placeholder="{{ $field->placeholder }}" @endif
          @if ($field->max) maxlength="{{ $field->max }}" @endif
          @if ($field->readonly) readonly @endif
          @if ($autoFill = \App\Admin\Form\Schema::autoFillTemplate($field, $prefix)) data-autofill="{{ $autoFill }}" @endif>{{ is_scalar($value) ? $value : '' }}</textarea>
