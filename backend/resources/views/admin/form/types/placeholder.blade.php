@php $out = ($field->get('content'))($record ?? null, $values); @endphp
<div class="note" data-live="{{ $field->name }}" data-live-kind="placeholder">{{ $out }}</div>
