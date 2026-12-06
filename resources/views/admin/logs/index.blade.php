@extends('layouts.admin')
@section('title', 'Admin log')
@section('admin')
<div class="pageHeader"><h1>Admin log</h1></div>
<div class="block">
    <div class="block-body" style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <form method="GET" style="display:flex;gap:8px;">
            <input name="q" value="{{ request('q') }}" placeholder="Search the log">
            <button class="button button--small">Search</button>
        </form>
        <span style="font-size:13px;color:var(--textMuted)">{{ $logs->total() }} entries</span>
    </div>
    <table class="table">
        <thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td style="white-space:nowrap;">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                    <td>{{ $log->username }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td>{{ $log->description }}</td>
                    <td dir="ltr">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:var(--textMuted)">Nothing logged yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $logs->links() }}
</div>
@endsection
