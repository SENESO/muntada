@extends('layouts.app')
@section('title', 'Members online')
@section('content')
<div class="pageHeader"><h1>Members online</h1></div>
<div class="block">
    <div class="block-body onlineList">
        @forelse($online as $member)
            <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username]) }}">{{ $member->username }}</a>@if(!$loop->last),@endif
        @empty
            <span style="color:var(--text-secondary);">Nobody is online right now.</span>
        @endforelse
    </div>
</div>
@endsection
