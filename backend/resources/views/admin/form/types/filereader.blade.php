<div class="filereader">
    <input class="input" type="file" id="{{ $id }}" accept="{{ $field->get('accept', '.svg,image/svg+xml,text/plain') }}"
           @if ($field->get('maxKb')) data-max-kb="{{ $field->get('maxKb') }}" @endif
           data-filereader data-into="{{ \App\Admin\Form\Schema::inputName($prefix, $field->get('into')) }}">
</div>
