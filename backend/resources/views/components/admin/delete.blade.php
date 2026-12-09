{{--
    THE delete button of the admin. Every delete (edit page, list row, child records) uses this one component, and
    the question it asks comes from lang/en/admin.php, so the wording is the same everywhere.

    <x-admin.delete :url="$resource->url('destroy', $record)" :label="$resource->label()" />
--}}
@props(['url', 'label' => 'record', 'text' => null, 'compact' => false])
<form method="POST" action="{{ $url }}" class="inline-form"
      data-confirm
      data-confirm-title="{{ __('admin.confirm.delete_title', ['label' => $label]) }}"
      data-confirm-text="{{ $text ?? __('admin.confirm.delete_text') }}"
      data-confirm-button="{{ __('admin.confirm.delete_button') }}"
      data-confirm-danger>
    @csrf
    @method('DELETE')
    @if ($compact)
        <button type="submit" class="icon-btn icon-btn-danger" title="{{ __('admin.confirm.delete_button') }}"><x-admin.icon name="trash"/></button>
    @else
        <button type="submit" class="btn btn-danger"><x-admin.icon name="trash"/> {{ __('admin.confirm.delete_button') }}</button>
    @endif
</form>
