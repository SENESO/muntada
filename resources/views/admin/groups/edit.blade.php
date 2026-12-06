@extends('layouts.admin')
@section('title', $group->exists ? 'Edit group' : 'Create group')
@section('admin')
<div class="pageHeader"><h1>{{ $group->exists ? 'Edit group' : 'Create group' }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $group->exists ? route('admin.groups.update', $group) : route('admin.groups.store') }}">
        @csrf
        @if($group->exists)@method('PUT')@endif
        <div class="formRow"><label>Title</label><input name="title" value="{{ old('title', $group->title) }}" required></div>
        <div class="formRow"><label>User title (shown under the name)</label><input name="user_title" value="{{ old('user_title', $group->user_title) }}"></div>
        <div class="formRow"><label>Banner text</label><input name="banner_text" value="{{ old('banner_text', $group->banner_text) }}"></div>
        <div class="formRow">
            <label>Banner style</label>
            <select name="banner_class">
                @foreach(['userBanner--default', 'userBanner--admin', 'userBanner--mod', 'userBanner--muted'] as $class)
                    <option value="{{ $class }}" @selected(old('banner_class', $group->banner_class) === $class)>{{ $class }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow"><label>Username CSS (e.g. color: #ff3b30; font-weight: 600;)</label><input name="username_css" value="{{ old('username_css', $group->username_css) }}"></div>
        <div class="formRow"><label>Display style priority</label><input type="number" name="display_style_priority" value="{{ old('display_style_priority', $group->display_style_priority ?? 0) }}" style="width:110px;"></div>
        <button class="button button--primary">{{ $group->exists ? 'Save changes' : 'Create group' }}</button>
    </form>
</div></div>
@endsection
