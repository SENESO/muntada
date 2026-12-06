@extends('layouts.app')
@section('title', 'Following')
@section('content')
<div class="pageHeader"><h1>Members you follow</h1></div>
<div class="block">
    @forelse($following as $member)
        <div class="memberRow">
            <img src="{{ $member->avatarUrl() }}" class="avatar" alt="">
            <div class="memberRow-main"><a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username]) }}" style="font-weight:600;color:var(--text);">{{ $member->username }}</a></div>
            <form method="POST" action="{{ route('members.unfollow', $member) }}">@csrf @method('DELETE')<button class="button button--small">Unfollow</button></form>
        </div>
    @empty
        <div class="emptyState">You are not following anyone yet.</div>
    @endforelse
</div>
{{ $following->links('partials.pagination') }}
@endsection
