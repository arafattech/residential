@extends('admin.layouts.app')
@section('title', 'Dashboard')

@push('head')
    @php $asset = fn (string $file) => asset($file).'?v='.(is_file(public_path($file)) ? filemtime(public_path($file)) : 1); @endphp
    <link rel="stylesheet" href="{{ $asset('admin-ui/dashboard.css') }}">
    <script src="{{ $asset('admin-ui/dashboard.js') }}" defer></script>
@endpush

@section('content')
<div class="dash">
    <div class="page-head dash-head">
        <div>
            <h1 class="page-title">Dashboard</h1>
            @if ($panels)
                <p class="muted dash-updated">Updated {{ now()->format('H:i') }}</p>
            @endif
        </div>
        @if ($panels)
            <div class="page-actions">
                <a class="btn btn-ghost" href="{{ request()->fullUrl() }}" title="Load the latest numbers"><x-admin.icon name="refresh"/> Refresh</a>
                @include('admin.dashboard.parts.period')
            </div>
        @endif
    </div>

    @if ($panels === [])
        <div class="card dash-card">
            <div class="empty">
                <x-admin.icon name="home"/>
                <h3>Nothing to show here yet</h3>
                <p>The dashboard shows the leads and the website numbers. Use the menu on the left to work on your content.</p>
            </div>
        </div>
    @else
        <div class="dash-grid">
            @foreach ($panels as $panel)
                @php $widget = $panel['widget']; @endphp
                <section class="dash-cell dash-{{ $widget->span() }}" data-widget="{{ $widget->key() }}" aria-labelledby="w-{{ $widget->key() }}-title">
                    @include($widget->view(), ['d' => $panel['data'], 'widget' => $widget, 'range' => $range])
                </section>
            @endforeach
        </div>
    @endif
</div>
@endsection
