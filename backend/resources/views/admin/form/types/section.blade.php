@php $collapsible = $field->get('collapsible'); @endphp
<{{ $collapsible ? 'details' : 'section' }} class="card section" @if ($collapsible && ! $field->get('collapsed')) open @endif>
    @if ($field->label)
        <{{ $collapsible ? 'summary' : 'header' }} class="section-head">
            <h3>{{ $field->label }}</h3>
            @if ($field->get('description'))<p class="muted">{{ $field->get('description') }}</p>@endif
        </{{ $collapsible ? 'summary' : 'header' }}>
    @endif
    <div class="section-body">
        @include('admin.form.fields', ['fields' => $field->children, 'columns' => $field->get('columns', 1)])
    </div>
</{{ $collapsible ? 'details' : 'section' }}>
