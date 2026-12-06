@extends('layouts.admin')
@section('title', $reaction->exists ? 'Edit reaction' : 'Create reaction')
@section('admin')
<div class="pageHeader"><h1>{{ $reaction->exists ? 'Edit reaction' : 'Create reaction' }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $reaction->exists ? route('admin.reactions.update', $reaction) : route('admin.reactions.store') }}">
        @csrf
        @if($reaction->exists)@method('PUT')@endif
        <div class="formRow"><label>Title</label><input name="title" value="{{ old('title', $reaction->title) }}" required></div>
        <div class="formRow"><label>Emoji</label><input name="emoji" value="{{ old('emoji', $reaction->emoji) }}" required style="width:100px;"></div>
        <div class="formRow"><label>Color</label><input name="color" value="{{ old('color', $reaction->color ?: '#0a84ff') }}" required style="width:110px;"></div>
        <div class="formRow"><label>Score (affects reaction score on profiles)</label><input type="number" name="score" value="{{ old('score', $reaction->score ?? 1) }}" min="-10" max="10" style="width:90px;"></div>
        <div class="formRow"><label>Display order</label><input type="number" name="display_order" value="{{ old('display_order', $reaction->display_order ?? 10) }}" style="width:90px;"></div>
        <div class="formRow"><label style="font-weight:400;"><input type="checkbox" name="active" value="1" @checked(old('active', $reaction->active ?? true))> Active</label></div>
        <button class="button button--primary">{{ $reaction->exists ? 'Save changes' : 'Create reaction' }}</button>
    </form>
</div></div>
@endsection
