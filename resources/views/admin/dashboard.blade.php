@extends('layouts.admin')
@section('title', 'Admin dashboard')
@section('admin')
<div class="pageHeader"><h1>Dashboard</h1></div>
<div class="statsGrid" style="margin-bottom:20px;">
    <div class="statCard"><div class="statCard-value">{{ number_format($counts['users']) }}</div><div class="statCard-label">Members</div></div>
    <div class="statCard"><div class="statCard-value">{{ number_format($counts['threads']) }}</div><div class="statCard-label">Threads</div></div>
    <div class="statCard"><div class="statCard-value">{{ number_format($counts['posts']) }}</div><div class="statCard-label">Messages</div></div>
    <div class="statCard"><div class="statCard-value">{{ $counts['openReports'] }}</div><div class="statCard-label"><a href="{{ route('mod.reports') }}">Open reports</a></div></div>
    <div class="statCard"><div class="statCard-value">{{ $counts['pendingApproval'] }}</div><div class="statCard-label"><a href="{{ route('mod.approval') }}">Awaiting approval</a></div></div>
    <div class="statCard"><div class="statCard-value">{{ $counts['banned'] }}</div><div class="statCard-label">Banned accounts</div></div>
</div>
<div class="layout-columns">
    <div class="block" style="flex:1;">
        <div class="block-header">Newest members</div>
        @foreach($recentUsers as $member)
            <div class="memberRow">
                <img src="{{ $member->avatarUrl() }}" class="avatar avatar--small" alt="">
                <div class="memberRow-main">
                    <a href="{{ route('admin.users.edit', $member) }}" style="font-weight:600;color:var(--text);">{{ $member->username }}</a>
                    <span style="color:var(--text-tertiary);font-size:12px;"> · {{ $member->email }}</span>
                </div>
                <span style="color:var(--text-tertiary);font-size:12px;">{{ $member->created_at->diffForHumans() }}</span>
            </div>
        @endforeach
    </div>
    <div class="block" style="flex:1;">
        <div class="block-header">Environment</div>
        <div class="block-body" style="font-size:13.5px;color:var(--text-secondary);">
            PHP {{ $phpVersion }}<br>
            MySQL {{ $mysqlVersion }}<br>
            Laravel {{ app()->version() }}
        </div>
        <div class="block-header">Maintenance</div>
        <div class="block-body" style="display:flex;gap:8px;flex-wrap:wrap;">
            <form method="POST" action="{{ route('admin.tools.rebuild') }}">@csrf<button class="button button--small">Rebuild counters</button></form>
            <form method="POST" action="{{ route('admin.tools.flush-permissions') }}">@csrf<button class="button button--small">Flush permission caches</button></form>
        </div>
    </div>
</div>
@endsection
