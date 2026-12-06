@extends('layouts.app')
@section('title', 'Conversations')
@section('content')
<div class="pageHeader">
    <h1>Conversations @if($unreadCount)<span class="countBadge" data-unread-count>{{ $unreadCount }} unread</span>@endif</h1>
    @perm('startConversation')
        <a href="{{ route('conversations.create') }}" class="button button--primary">+ New conversation</a>
    @endperm
</div>
<div class="segmented" role="tablist">
    <a href="{{ route('conversations.index') }}" class="segmented-item {{ $filter === 'all' ? 'is-active' : '' }}" role="tab">All</a>
    <a href="{{ route('conversations.index', ['filter' => 'unread']) }}" class="segmented-item {{ $filter === 'unread' ? 'is-active' : '' }}" role="tab">Unread @if($unreadCount)<span class="segmented-count">{{ $unreadCount }}</span>@endif</a>
    <a href="{{ route('conversations.index', ['filter' => 'starred']) }}" class="segmented-item {{ $filter === 'starred' ? 'is-active' : '' }}" role="tab">Starred</a>
</div>
<div class="block">
    @forelse($recipients as $recipient)
        @php $conversation = $recipient->conversation; $unread = !$recipient->last_read_at || $conversation->last_message_at > $recipient->last_read_at; @endphp
        <div class="conversationRow {{ $unread ? 'is-unread' : '' }}" data-conversation-row>
            <a href="{{ route('conversations.show', $conversation) }}" class="conversationRow-main" style="color:inherit;">
            <img src="{{ $conversation->starter->avatarUrl() }}" class="avatar" alt="">
            <div class="threadRow-main">
                <div class="threadRow-title">
                    @if($unread)<span class="unreadDot" data-unread-dot aria-label="Unread"></span>@endif
                    <span class="title" style="color:var(--text);">{{ $conversation->title }}</span>
                </div>
                <div class="threadRow-meta">
                    with {{ $conversation->recipients->where('user_id', '!=', auth()->id())->map(fn ($r) => $r->user->username)->join(', ') ?: 'yourself' }}
                    · {{ $conversation->last_message_at?->diffForHumans() }}
                </div>
            </div>
            <div class="threadRow-stats"><strong>{{ $conversation->reply_count + 1 }}</strong>{{ $conversation->reply_count === 0 ? 'Message' : 'Messages' }}</div>
            </a>
            <form method="POST" action="{{ route('conversations.star', $conversation) }}" class="conversationRow-star">
                @csrf
                <button class="starButton {{ $recipient->is_starred ? 'is-starred' : '' }}" aria-pressed="{{ $recipient->is_starred ? 'true' : 'false' }}" title="{{ $recipient->is_starred ? 'Unstar' : 'Star' }} this conversation">
                    <x-icon name="star" />
                </button>
            </form>
        </div>
    @empty
        <div class="emptyState"><div class="emptyState-icon"><x-icon name="envelope" /></div>
            @if($filter === 'unread') Nothing unread. Everything here has been read.
            @elseif($filter === 'starred') No starred conversations yet. Star one to keep it here.
            @else No conversations yet. @endif
        </div>
    @endforelse
</div>
@endsection
