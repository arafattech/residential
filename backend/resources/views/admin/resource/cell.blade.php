@php
    use App\Admin\Support\Files;

    $v = $c->value($record);
    $color = $c->color ? ($c->color)($v, $record) : null;
    $tip = $c->tooltip ? ($c->tooltip)($record) : null;
@endphp
@switch($c->type)
    @case('toggle')
        <label class="switch" title="{{ $c->labelText() }}">
            <input type="checkbox" data-toggle data-url="{{ $resource->url('toggle', $record) }}" data-field="{{ $c->name }}" @checked((bool) $v) @disabled(! $canEditRow)>
            <span class="switch-ui"></span>
        </label>
        @break
    @case('image')
        @php $src = Files::url($v); @endphp
        @if ($src)
            <img class="thumb" src="{{ $src }}" alt="" loading="lazy">
        @else
            <span class="thumb thumb-empty"></span>
        @endif
        @break
    @case('html')
        {!! ($c->format)($v, $record) !!}
        @break
    @case('badge')
        @php $text = $c->display($record); @endphp
        @if ($text !== null)
            <span class="badge badge-{{ $color ?: 'gray' }}" @if($tip) title="{{ $tip }}" @endif>{{ $text }}</span>
        @endif
        @break
    @default
        @php $text = $c->display($record); $href = $c->href ? ($c->href)($record) : null; @endphp
        @if ($text !== null)
            <span class="cell-text {{ $c->bold ? 'is-bold' : '' }} {{ $c->wrap ? 'is-wrap' : '' }} {{ $color ? 'text-'.$color : '' }}" @if($tip) title="{{ $tip }}" @endif>
                @if ($href)<a href="{{ $href }}">{{ $text }}</a>@else{{ $text }}@endif
            </span>
        @else
            <span class="muted">—</span>
        @endif
@endswitch
