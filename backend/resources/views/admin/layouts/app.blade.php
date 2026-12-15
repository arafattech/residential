<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <meta name="admin-upload-url" content="{{ route('admin.uploads') }}">
    <meta name="admin-slug-url" content="{{ route('admin.slug') }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    @include('admin.partials.assets')
    @stack('head')
</head>
<body class="admin">
@include('admin.partials.icons')

<div class="shell" id="shell">
    <aside class="sidebar" id="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="brand">
            <span class="brand-mark">{{ mb_substr(config('app.name'), 0, 1) }}</span>
            <span class="brand-name">{{ config('app.name') }}</span>
        </a>

        <nav class="nav" aria-label="Main">
            <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" title="Dashboard">
                <x-admin.icon name="home"/><span class="nav-label">Dashboard</span>
            </a>
            @foreach ($navigation as $group)
                <div class="nav-group">{{ $group['group'] }}</div>
                @foreach ($group['items'] as $item)
                    <a href="{{ $item['url'] }}" class="nav-item {{ request()->is('admin/'.$item['slug']) || request()->is('admin/'.$item['slug'].'/*') ? 'is-active' : '' }}" title="{{ $item['label'] }}">
                        <x-admin.icon :name="$item['icon']"/>
                        <span class="nav-label">{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span class="nav-badge" title="{{ $item['badgeTitle'] }}">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="sidebar-user">
            <div class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="sidebar-user-text">
                <div class="sidebar-user-name">{{ auth()->user()->name }}</div>
                <div class="sidebar-user-role">{{ auth()->user()->getRoleNames()->implode(', ') ?: 'No role' }}</div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="icon-btn" title="Sign out"><x-admin.icon name="logout"/></button>
            </form>
        </div>
    </aside>
    {{-- Every menu click loads a new page, and a new page starts the scrollable menu at the top. Put it back where it was before the first paint (core.js saves the position). It sits after the whole sidebar: before the user box below the menu exists, the menu is taller and the saved position would be cut short. --}}
    <script>(function () { var n = document.querySelector('.nav'), y = null; try { y = sessionStorage.getItem('admin.nav.scroll'); } catch (e) {} if (n && y !== null) n.scrollTop = +y || 0; })();</script>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn" id="sidebar-toggle" title="Show or hide the menu"><x-admin.icon name="sidebar"/></button>
            <div class="topbar-spacer"></div>
            @include('admin.partials.notifications')
        </header>
        <main class="content">
            @yield('content')
        </main>
    </div>
</div>

@php
    // a form that failed validation always gets the same notice on top of the messages under its fields
    $toasts = $errors->any() ? array_merge($toasts, [\App\Admin\Support\Toast::make('danger', __('admin.fix_errors'))]) : $toasts;
@endphp
<div class="toasts" id="toasts" aria-live="polite"></div>
<script type="application/json" id="initial-toasts">@json($toasts)</script>

{{-- The one confirm dialog. Any form with data-confirm opens it (see admin.js). --}}
<dialog class="modal" id="confirm-dialog">
    <form method="dialog" class="modal-box">
        <h3 class="modal-title" data-confirm-title></h3>
        <p class="modal-text" data-confirm-text></p>
        <div class="modal-actions">
            <button type="submit" value="cancel" class="btn">{{ __('admin.confirm.cancel_button') }}</button>
            <button type="submit" value="ok" class="btn btn-primary" data-confirm-ok></button>
        </div>
    </form>
</dialog>
@stack('scripts')
</body>
</html>
