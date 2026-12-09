@php
    $it = $field->get('inputType', 'text');
    $reveal = $it === 'password' && $field->get('reveal');
@endphp
@if ($reveal)<div class="input-reveal">@endif
<input class="input @if($error) is-invalid @endif" type="{{ $it }}" id="{{ $id }}" name="{{ $name }}"
       @if ($it !== 'password') value="{{ is_scalar($value) ? $value : '' }}" @endif
       @if ($field->placeholder) placeholder="{{ $field->placeholder }}" @endif
       @if ($field->max) maxlength="{{ $field->max }}" @endif
       @if ($field->readonly) readonly @endif
       @if ($it === 'password') autocomplete="new-password" @endif
       @if ($autoFill = \App\Admin\Form\Schema::autoFillTemplate($field, $prefix)) data-autofill="{{ $autoFill }}" @endif
       @if ($field->get('slug')) data-slug @endif
       @if ($field->get('slugTarget')) data-slug-target="{{ \App\Admin\Form\Schema::inputName($prefix, $field->get('slugTarget')) }}" @endif
       @if ($field->get('snakeTarget')) data-snake-target="{{ \App\Admin\Form\Schema::inputName($prefix, $field->get('snakeTarget')) }}" @endif
       @if ($titleSource) data-title-source @endif>
@if ($reveal)
    <button type="button" class="icon-btn" data-reveal title="Show or hide the password" aria-label="Show or hide the password"><x-admin.icon name="eye"/></button>
</div>
@endif
