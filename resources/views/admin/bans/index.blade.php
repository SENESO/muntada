@extends('layouts.admin')
@section('title', 'Bans')
@section('admin')
<div class="pageHeader"><h1>Banned users</h1></div>
<div class="block">
    <table class="table">
        <thead><tr><th>User</th><th>Reason</th><th>Banned by</th><th>Ends</th><th></th></tr></thead>
        <tbody>
            @forelse($bans as $ban)
                <tr>
                    <td><a href="{{ route('admin.users.edit', $ban->user) }}" style="color:var(--text);font-weight:600;">{{ $ban->user->username }}</a></td>
                    <td>{{ \Illuminate\Support\Str::limit($ban->reason, 60) }}</td>
                    <td>{{ $ban->bannedBy?->username ?? 'System' }}</td>
                    <td>{{ $ban->end_at ? $ban->end_at->format('M j, Y') : 'Permanent' }}</td>
                    <td>
                        <form method="POST" action="{{ route('members.unban', $ban->user) }}">
                            @csrf @method('DELETE')
                            <button class="button button--small">Lift ban</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:var(--text-secondary);">No banned users.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="block-body">{{ $bans->links('partials.pagination') }}</div>
</div>
@endsection
