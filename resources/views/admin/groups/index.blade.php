@extends('layouts.admin')
@section('title', 'User groups')
@section('admin')
<div class="pageHeader">
    <h1>User groups</h1>
    <a href="{{ route('admin.groups.create') }}" class="button button--small button--primary">+ New group</a>
</div>
<div class="block">
    <table class="table">
        <thead><tr><th>Title</th><th>Banner</th><th>Priority</th><th>Members</th><th></th></tr></thead>
        <tbody>
            @foreach($groups as $group)
                <tr>
                    <td><span style="{{ $group->username_css }};font-weight:600;">{{ $group->title }}</span></td>
                    <td>@if($group->banner_text)<span class="message-userBanner {{ $group->banner_class }}">{{ $group->banner_text }}</span>@endif</td>
                    <td>{{ $group->display_style_priority }}</td>
                    <td>{{ $group->users_count }}</td>
                    <td><a href="{{ route('admin.groups.edit', $group) }}" class="button button--small">Edit</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
