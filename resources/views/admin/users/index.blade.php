@extends('layouts.admin')
@section('title', 'Users')
@section('admin')
<div class="pageHeader">
    <h1>Users</h1>
    <form method="GET" style="display:flex;gap:8px;">
        <input name="q" value="{{ request('q') }}" placeholder="Search users…">
        <button class="button button--small">Search</button>
    </form>
</div>
<form method="POST" action="{{ route('admin.users.batch') }}" id="batch-form">
    @csrf
    <div class="block">
        <div class="block-body" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <strong style="font-size:13.5px;">With selected:</strong>
            <select name="action" style="width:220px;" required>
                <option value="">Choose an action…</option>
                <option value="activate">Activate accounts</option>
                <option value="ban">Ban</option>
                <option value="unban">Lift ban</option>
                <option value="add_group">Add to secondary group</option>
                <option value="remove_group">Remove from secondary group</option>
                <option value="alert">Send an alert</option>
            </select>
            <select name="group_id" style="width:200px;">
                <option value="">Group (for group actions)</option>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}">{{ $group->title }}</option>
                @endforeach
            </select>
            <input name="alert_text" placeholder="Alert text (for alerts)" style="flex:1;min-width:200px;">
            <button class="button button--small button--primary">Apply</button>
        </div>
        <table class="table">
            <thead><tr>
                <th style="width:28px;"><input type="checkbox" onclick="document.querySelectorAll('.batch-check').forEach(c=>c.checked=this.checked)"></th>
                <th>User</th><th>Email</th><th>Group</th><th>Messages</th><th>Joined</th><th></th>
            </tr></thead>
            <tbody>
                @foreach($users as $member)
                    <tr>
                        <td><input class="batch-check" type="checkbox" name="user_ids[]" value="{{ $member->id }}"></td>
                        <td>
                            <a href="{{ route('admin.users.edit', $member) }}" style="font-weight:600;color:var(--text);">{{ $member->username }}</a>
                            @if($member->is_admin)<span class="label label--red">admin</span>@endif
                            @if($member->is_banned)<span class="label label--gray">banned</span>@endif
                        </td>
                        <td>{{ $member->email }}</td>
                        <td>{{ $member->primaryGroup?->title }}</td>
                        <td>{{ number_format($member->message_count) }}</td>
                        <td>{{ $member->created_at->format('M j, Y') }}</td>
                        <td><a href="{{ route('admin.permissions.user', $member) }}" class="button button--small">Permissions</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</form>
{{ $users->links('partials.pagination') }}
@endsection
