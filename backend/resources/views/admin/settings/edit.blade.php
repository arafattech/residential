@extends('admin.layouts.app')
@section('title', 'Site Settings')

@section('content')
<div class="page-head">
    <div><h1 class="page-title">Site Settings</h1></div>
</div>

<form method="POST" action="{{ route('admin.site-settings.update') }}" class="form" id="resource-form" data-json-form novalidate data-operation="edit">
    @csrf
    @method('PUT')
    <input type="hidden" name="_tab" value="{{ request('tab') }}" data-tab-input>

    @include('admin.form.fields', [
        'fields' => $fields, 'values' => $values, 'prefix' => '', 'keyPrefix' => '', 'depth' => 0,
        'record' => null, 'operation' => 'edit', 'columns' => 1, 'titleField' => null,
    ])

    <div class="form-bar">
        <button type="submit" class="btn btn-primary">Save settings</button>
    </div>
</form>
@endsection
