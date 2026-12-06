@extends('layouts.admin')
@section('title', $prefix->exists ? 'Edit prefix' : 'Create prefix')
@section('admin')
<div class="pageHeader"><h1>{{ $prefix->exists ? 'Edit prefix' : 'Create prefix' }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $prefix->exists ? route('admin.prefixes.update', $prefix) : route('admin.prefixes.store') }}">
        @csrf
        @if($prefix->exists)@method('PUT')@endif
        <div class="formRow"><label>Title</label><input name="title" value="{{ old('title', $prefix->title) }}" required></div>
        <div class="formRow">
            <label>Style</label>
            <select name="css_class">
                @foreach(['label--blue', 'label--green', 'label--orange', 'label--red', 'label--purple', 'label--gray'] as $class)
                    <option value="{{ $class }}" @selected(old('css_class', $prefix->css_class ?: 'label--blue') === $class)>{{ $class }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow"><label>Display order</label><input type="number" name="display_order" value="{{ old('display_order', $prefix->display_order ?? 10) }}" style="width:90px;"></div>
        <button class="button button--primary">{{ $prefix->exists ? 'Save changes' : 'Create prefix' }}</button>
        @if($prefix->exists)
            <button form="delete-prefix" class="button button--danger" onclick="return confirm('Delete this prefix?')">Delete</button>
        @endif
    </form>
    @if($prefix->exists)
        <form id="delete-prefix" method="POST" action="{{ route('admin.prefixes.destroy', $prefix) }}">@csrf @method('DELETE')</form>
    @endif
</div></div>
@endsection
