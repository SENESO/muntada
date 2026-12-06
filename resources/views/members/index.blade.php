@extends('layouts.app')
@section('title', 'Members')
@section('content')
<div class="pageHeader">
    <h1>Members</h1>
    <form method="GET" style="display:flex;gap:8px;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search members…" style="width:200px;">
        <button class="button button--small">Search</button>
    </form>
</div>
<div class="block">
    <div class="block-header">
        <span>{{ $members->total() }} members</span>
        <span style="font-weight:400;text-transform:none;">
            Sort: <a href="{{ route('members.index', ['sort' => 'joined']) }}">Newest</a> ·
            <a href="{{ route('members.index', ['sort' => 'messages']) }}">Messages</a> ·
            <a href="{{ route('members.index', ['sort' => 'points']) }}">Points</a>
        </span>
    </div>
    @foreach($members as $member)
        <div class="memberRow">
            <img src="{{ $member->avatarUrl() }}" class="avatar" alt="">
            <div class="memberRow-main">
                <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username]) }}" style="font-weight:600;color:var(--text);{{ optional($member->primaryGroup)->username_css }}">{{ $member->username }}</a>
                <div style="color:var(--text-secondary);font-size:12.5px;">{{ $member->displayTitle() }} · Joined {{ $member->created_at->format('M Y') }}</div>
            </div>
            <div class="threadRow-stats"><strong>{{ number_format($member->message_count) }}</strong>Messages</div>
            <div class="threadRow-stats"><strong>{{ number_format($member->reaction_score) }}</strong>Points</div>
        </div>
    @endforeach
</div>
{{ $members->links('partials.pagination') }}
@endsection
