@extends('layouts.app')

@section('title', 'Reactions')

@section('content')
<div class="pageHeader"><h1>Reactions</h1></div>
<div class="block">
    @forelse($reactions as $reaction)
        <div class="memberRow">
            <img src="{{ $reaction->user->avatarUrl() }}" class="avatar" alt="">
            <div class="memberRow-main">
                <a href="{{ route('members.show', ['user' => $reaction->user_id, 'slug' => $reaction->user->username]) }}" style="font-weight:600;color:var(--text);">{{ $reaction->user->username }}</a>
                <span style="color:var(--text-secondary);font-size:13px;"> reacted <x-reaction :reaction="$reaction->reaction" :size="16" /> {{ $reaction->reaction->title }} · {{ $reaction->created_at->diffForHumans() }}</span>
            </div>
        </div>
    @empty
        <div class="emptyState">No reactions yet.</div>
    @endforelse
</div>
@endsection
