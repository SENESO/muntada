@extends('layouts.app')
@section('title', "What's new")
@section('content')
<div class="pageHeader">
    <h1>What's new @if($unreadCount)<span class="countBadge">{{ $unreadCount }} unread</span>@endif</h1>
</div>
<div class="segmented" role="tablist">
    <a href="{{ route('whats-new.index') }}" class="segmented-item {{ $tab === 'unread' ? 'is-active' : '' }}" role="tab">Unread threads</a>
    <a href="{{ route('whats-new.index', ['tab' => 'recent']) }}" class="segmented-item {{ $tab === 'recent' ? 'is-active' : '' }}" role="tab">Recent activity</a>
</div>
<div class="block">
    @forelse($threads as $thread)
        @include('partials.thread-row', ['thread' => $thread, 'context' => 'whats-new'])
    @empty
        <div class="emptyState"><div class="emptyState-icon"><x-icon name="check" /></div>
            @if($tab === 'unread') You have read everything. Nothing is waiting for you.
            @else Nothing has been posted in the last week. @endif
        </div>
    @endforelse
</div>
{{ $threads->links('partials.pagination') }}
@endsection
