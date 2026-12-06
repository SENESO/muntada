@extends('layouts.admin')
@section('title', $member->exists ? 'Edit user' : 'Create user')
@section('admin')
<div class="pageHeader"><h1>{{ $member->exists ? 'Edit '.$member->username : 'Create user' }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $member->exists ? route('admin.users.update', $member) : route('admin.users.store') }}">
        @csrf
        @if($member->exists)@method('PUT')@endif
        <div class="formRow"><label>Username</label><input name="username" value="{{ old('username', $member->username) }}" required></div>
        <div class="formRow"><label>Email</label><input name="email" type="email" value="{{ old('email', $member->email) }}" required></div>
        <div class="formRow"><label>Password {{ $member->exists ? '(leave blank to keep)' : '' }}</label><input name="password" type="password" {{ $member->exists ? '' : 'required' }}></div>
        <div class="formRow">
            <label>State</label>
            <select name="user_state">
                @foreach(['valid', 'email_confirm', 'disabled'] as $state)
                    <option value="{{ $state }}" @selected(old('user_state', $member->user_state ?? 'valid') === $state)>{{ ucfirst(str_replace('_', ' ', $state)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow">
            <label>Primary group</label>
            <select name="primary_group_id">
                @foreach($groups as $group)
                    <option value="{{ $group->id }}" @selected(old('primary_group_id', $member->primary_group_id ?? 2) == $group->id)>{{ $group->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow">
            <label>Secondary groups</label>
            @foreach($groups as $group)
                <label style="font-weight:400;display:block;"><input type="checkbox" name="secondary_groups[]" value="{{ $group->id }}" @checked(in_array($group->id, old('secondary_groups', $member->exists ? $member->groups->pluck('id')->all() : [])))> {{ $group->title }}</label>
            @endforeach
        </div>
        <div class="formRow">
            <label style="font-weight:400;"><input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', $member->is_admin))> Administrator</label>
            <label style="font-weight:400;"><input type="checkbox" name="is_staff" value="1" @checked(old('is_staff', $member->is_staff))> Staff badge</label>
        </div>
        <button class="button button--primary">{{ $member->exists ? 'Save changes' : 'Create user' }}</button>
    </form>
</div></div>
@endsection
