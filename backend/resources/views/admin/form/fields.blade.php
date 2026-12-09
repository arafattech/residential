{{--
    One level of a form: a grid of fields. Used by the page form, by sections and tabs, and by every repeater item and
    builder block. Needs: $fields, $values (this level's values), $prefix (name="" prefix), $keyPrefix (error key prefix),
    $depth (how deep in repeaters/builders), $record, $operation, $columns, $titleField.
--}}
<div class="fields" style="--cols: {{ $columns ?? 1 }}">
    @foreach ($fields as $field)
        @continue(! $field->isVisible($record ?? null, $operation ?? 'edit'))
        @include('admin.form.field')
    @endforeach
</div>
