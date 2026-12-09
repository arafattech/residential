@php
    $v = fn (string $file) => asset($file).'?v='.(is_file(public_path($file)) ? filemtime(public_path($file)) : 1);
@endphp
<link rel="stylesheet" href="{{ $v('admin-ui/admin.css') }}">
<script src="{{ $v('admin-ui/js/core.js') }}" defer></script>
<script src="{{ $v('admin-ui/js/forms.js') }}" defer></script>
<script src="{{ $v('admin-ui/js/collections.js') }}" defer></script>
<script src="{{ $v('admin-ui/js/rich.js') }}" defer></script>
<script src="{{ $v('admin-ui/js/tables.js') }}" defer></script>
<script src="{{ $v('admin-ui/js/notifications.js') }}" defer></script>
