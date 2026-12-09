{{-- A button made with App\Admin\Support\Action: a link, or a POST (with an "are you sure" question). --}}
@php $cls = 'btn'.($action->color === 'primary' ? ' btn-primary' : ($action->color === 'danger' ? ' btn-danger' : ($action->color === 'success' ? ' btn-success' : ($action->color === 'warning' ? ' btn-warning' : '')))); @endphp
@if ($action->post)
    <form method="POST" action="{{ $action->url }}" class="inline-form"
          @if ($action->confirmTitle)
              data-confirm data-confirm-title="{{ $action->confirmTitle }}" data-confirm-text="{{ $action->confirmText }}"
              data-confirm-button="{{ $action->label }}" @if($action->color === 'danger') data-confirm-danger @endif
          @endif>
        @csrf
        <button type="submit" class="{{ $cls }}">@if($action->icon)<x-admin.icon :name="$action->icon"/>@endif {{ $action->label }}</button>
    </form>
@else
    <a class="{{ $cls }}" href="{{ $action->url }}" @if($action->newTab) target="_blank" rel="noopener" @endif>@if($action->icon)<x-admin.icon :name="$action->icon"/>@endif {{ $action->label }}</a>
@endif
