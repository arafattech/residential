@php
    $labels = [
        'bold' => ['B', 'Bold'], 'italic' => ['I', 'Italic'], 'underline' => ['U', 'Underline'], 'h2' => ['H2', 'Heading'], 'h3' => ['H3', 'Subheading'],
        'link' => ['Link', 'Link'], 'blockquote' => ['“', 'Quote'], 'bulletList' => ['•', 'Bullet list'], 'orderedList' => ['1.', 'Numbered list'],
        'undo' => ['↶', 'Undo'], 'redo' => ['↷', 'Redo'],
    ];
@endphp
<div class="rich @if($error) is-invalid @endif" data-rich>
    <div class="rich-toolbar">
        @foreach ($field->get('toolbar', []) as $cmd)
            @continue(! isset($labels[$cmd]))
            <button type="button" class="rich-btn rich-{{ $cmd }}" data-cmd="{{ $cmd }}" title="{{ $labels[$cmd][1] }}">{{ $labels[$cmd][0] }}</button>
        @endforeach
    </div>
    <div class="rich-link" hidden>
        <input class="input input-sm" type="url" placeholder="https://" data-link-input>
        <button type="button" class="btn btn-sm btn-primary" data-link-apply>Apply</button>
        <button type="button" class="btn btn-sm" data-link-remove>Remove link</button>
    </div>
    <div class="rich-body" id="{{ $id }}" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="{{ $field->placeholder }}"></div>
    <textarea class="rich-input" name="{{ $name }}" hidden>{{ is_scalar($value) ? $value : '' }}</textarea>
</div>
