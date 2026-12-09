<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>Sign in · {{ config('app.name') }}</title>
    @include('admin.partials.assets')
</head>
<body class="admin admin-login">
@include('admin.partials.icons')
<main class="login-card">
    <div class="login-brand">
        <span class="brand-mark">{{ mb_substr(config('app.name'), 0, 1) }}</span>
        <h1>Sign in</h1>
        <p class="muted">{{ config('app.name') }} admin</p>
    </div>
    <form method="POST" action="{{ route('admin.login.store') }}" class="login-form">
        @csrf
        <div class="field">
            <label class="label" for="email">Email address <span class="req">*</span></label>
            <input class="input @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label class="label" for="password">Password <span class="req">*</span></label>
            <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label>
        <button type="submit" class="btn btn-primary btn-block">Sign in</button>
    </form>
</main>
<div class="toasts" id="toasts" aria-live="polite"></div>
<script type="application/json" id="initial-toasts">[]</script>
</body>
</html>
