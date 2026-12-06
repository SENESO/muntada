@extends('layouts.app')
@section('title', 'Ignoring')
@section('content')
<div class="pageHeader"><h1>Ignored members</h1></div>
<div class="block">
    @forelse($ignoring as $member)
        <div class="memberRow">
            <img src="{{ $member->avatarUrl() }}" class="avatar" alt="">
            <div class="memberRow-main"><a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username]) }}" style="font-weight:600;color:var(--text);">{{ $member->username }}</a></div>
            <form method="POST" action="{{ route('members.unignore', $member) }}">@csrf @method('DELETE')<button class="button button--small">Unignore</button></form>
        </div>
    @empty
        <div class="emptyState">You are not ignoring anyone.</div>
    @endforelse
</div>
{{ $ignoring->links('partials.pagination') }}
@endsection
