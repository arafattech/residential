@php
    use Illuminate\Support\Str;
    $tabs = collect($field->children)->filter(fn ($t) => $t->isVisible($record ?? null, $operation ?? 'edit'))->values();
@endphp
<div class="tabs" data-tabs>
    <div class="tab-list" role="tablist">
        @foreach ($tabs as $tab)
            <button type="button" class="tab-btn" role="tab" data-tab="{{ Str::slug($tab->label) }}">{{ $tab->label }}</button>
        @endforeach
    </div>
    @foreach ($tabs as $tab)
        <div class="tab-panel" role="tabpanel" data-panel="{{ Str::slug($tab->label) }}" @unless ($loop->first) hidden @endunless>
            @include('admin.form.fields', ['fields' => $tab->children, 'columns' => $tab->get('columns', $field->get('columns', 1))])
        </div>
    @endforeach
</div>
