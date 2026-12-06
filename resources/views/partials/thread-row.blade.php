{{--
    One thread row, shared by the forum thread list and What's new so the two
    pages cannot drift apart.
    Expects: $thread, optional $context ('forum' | 'whats-new', default 'forum').
--}}
@php
    $context = $context ?? 'forum';
    $isUnread = auth()->check() && ($thread->is_unread ?? false);
    $jumpTo = auth()->check() ? ($thread->first_unread_post_id ?? null) : null;
@endphp
<div class="threadRow {{ $thread->sticky ? 'is-sticky' : '' }} {{ $isUnread ? 'is-unread' : '' }} {{ $thread->discussion_state === 'deleted' ? 'is-deleted' : '' }} {{ $thread->discussion_state === 'moderated' ? 'is-moderated' : '' }}">
    <div class="threadRow-avatar"><img src="{{ $thread->user?->avatarUrl() }}" class="avatar" alt=""></div>
    <div class="threadRow-main">
        <div class="threadRow-title">
            @if($thread->sticky)<span class="threadRow-flag" title="Sticky"><x-icon name="pin" /></span>@endif
            @if(!$thread->discussion_open)<span class="threadRow-flag" title="Locked"><x-icon name="lock" /></span>@endif
            @if($thread->prefix)<span class="label {{ $thread->prefix->css_class }}">{{ $thread->prefix->title }}</span>@endif
            <span class="threadRow-headline">
                @if($isUnread)<span class="unreadDot" aria-label="Unread"></span>@endif
                <a class="title" href="{{ $thread->url() }}">{{ $thread->title }}</a>
            </span>
            @if($jumpTo)
                <a class="jumpUnread" href="{{ route('posts.show', $jumpTo) }}" title="Go to the first unread post">Go to first unread</a>
            @endif
            @if($thread->discussion_state === 'moderated')<span class="label label--orange">Awaiting approval</span>@endif
            @if($thread->discussion_state === 'deleted')<span class="label label--red">Deleted</span>@endif
        </div>
        <div class="threadRow-meta">
            @if($context === 'whats-new')
                {{ $thread->node?->title }} · {{ $thread->username }}
            @else
                {{ $thread->username }} · {{ $thread->created_at?->diffForHumans() }}
            @endif
            @if($thread->tags->isNotEmpty())
                · <x-icon name="tag" /> {{ $thread->tags->pluck('tag')->join(', ') }}
            @endif
        </div>
    </div>
    <div class="threadRow-stats">
        <strong>{{ number_format($thread->reply_count) }}</strong>
        Replies
    </div>
    <div class="threadRow-stats">
        <strong>{{ number_format($thread->view_count) }}</strong>
        Views
    </div>
    <div class="threadRow-latest">
        @if($thread->last_post_at)
            <span>{{ $thread->last_post_at->diffForHumans() }}</span><br>
            <span>{{ $thread->last_post_username }}</span>
        @endif
    </div>
</div>
