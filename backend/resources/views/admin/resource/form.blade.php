@extends('admin.layouts.app')
@section('title', ($record ? 'Edit ' : 'New ').$resource->label())

@section('content')
@php
    $user = auth()->user();
    $creating = $record === null;
    $actions = $creating ? [] : collect($resource->recordActions($record))->filter(fn ($a) => $a->isVisible());
    $canDelete = ! $creating && $resource->canDelete($user, $record);
@endphp

<div class="page-head">
    <div>
        <nav class="crumbs"><a href="{{ $resource->url('index') }}">{{ $resource->navLabel() }}</a><x-admin.icon name="chevron-right"/><span>{{ $creating ? 'Create' : 'Edit' }}</span></nav>
        <h1 class="page-title">{{ $creating ? 'New '.$resource->label() : 'Edit '.$resource->label() }}</h1>
    </div>
    <div class="page-actions">
        @foreach ($actions as $action)
            @include('admin.partials.action', ['action' => $action])
        @endforeach
        @if ($canDelete)
            <x-admin.delete :url="$resource->url('destroy', $record)" :label="$resource->label()"/>
        @endif
    </div>
</div>

<form method="POST" class="form" id="resource-form" data-json-form novalidate
      action="{{ $creating ? $resource->url('store') : $resource->url('update', $record) }}"
      data-live-base="{{ url('admin/'.$resource->slug().'/live') }}" @unless($creating) data-record="{{ $record->getKey() }}" @endunless
      data-operation="{{ $operation }}">
    @csrf
    @unless ($creating) @method('PUT') @endunless

    @include('admin.form.fields', [
        'fields' => $fields, 'values' => $values, 'prefix' => '', 'keyPrefix' => '', 'depth' => 0,
        'record' => $record, 'operation' => $operation, 'columns' => $resource->formColumns(), 'titleField' => null,
    ])

    <div class="form-bar">
        <button type="submit" class="btn btn-primary">{{ $creating ? 'Create' : 'Save changes' }}</button>
        <a href="{{ $resource->url('index') }}" class="btn">Cancel</a>
    </div>
</form>

@if (! $creating && $resource->editFooterView())
    @include($resource->editFooterView(), ['resource' => $resource, 'record' => $record] + $resource->editFooterData($record))
@endif
@endsection
