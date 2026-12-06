@extends('layouts.admin')
@section('title', $definition->exists ? 'Edit warning definition' : 'Create warning definition')
@section('admin')
<div class="pageHeader"><h1>{{ $definition->exists ? 'Edit warning definition' : 'Create warning definition' }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $definition->exists ? route('admin.warning-definitions.update', $definition) : route('admin.warning-definitions.store') }}">
        @csrf
        @if($definition->exists)@method('PUT')@endif
        <div class="formRow"><label>Title</label><input name="title" value="{{ old('title', $definition->title) }}" required></div>
        <div class="formRow"><label>Default points</label><input type="number" name="points_default" value="{{ old('points_default', $definition->points_default ?? 1) }}" min="0" max="100" style="width:90px;"></div>
        <div class="formRow"><label>Expiry (days, 0 = never)</label><input type="number" name="expiry_days" value="{{ old('expiry_days', $definition->expiry_days ?? 0) }}" min="0" style="width:90px;"></div>
        <div class="formRow"><label style="font-weight:400;"><input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $definition->is_enabled ?? true))> Enabled</label></div>
        <button class="button button--primary">{{ $definition->exists ? 'Save changes' : 'Create definition' }}</button>
    </form>
</div></div>
@endsection
