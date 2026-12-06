@extends('layouts.admin')
@section('title', $notice->exists ? 'Edit notice' : 'Create notice')
@section('admin')
<div class="pageHeader"><h1>{{ $notice->exists ? 'Edit notice' : 'Create notice' }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $notice->exists ? route('admin.notices.update', $notice) : route('admin.notices.store') }}">
        @csrf
        @if($notice->exists)@method('PUT')@endif
        <div class="formRow"><label>Title</label><input name="title" value="{{ old('title', $notice->title) }}" required></div>
        <div class="formRow"><label>Message</label><textarea name="message" style="min-height:100px;" required>{{ old('message', $notice->message) }}</textarea></div>
        <div class="formRow"><label>Display order</label><input type="number" name="display_order" value="{{ old('display_order', $notice->display_order ?? 10) }}" style="width:90px;"></div>
        <div class="formRow"><label style="font-weight:400;"><input type="checkbox" name="active" value="1" @checked(old('active', $notice->active ?? true))> Active</label></div>
        <button class="button button--primary">{{ $notice->exists ? 'Save changes' : 'Create notice' }}</button>
    </form>
</div></div>
@endsection
