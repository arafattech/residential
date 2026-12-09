<div class="color" data-color>
    <input type="color" class="color-swatch" value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', (string) $value) ? $value : '#000000' }}" aria-label="Pick a colour" data-color-swatch>
    <input class="input @if($error) is-invalid @endif" type="text" id="{{ $id }}" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}" maxlength="20" placeholder="#rrggbb" data-color-text>
</div>
