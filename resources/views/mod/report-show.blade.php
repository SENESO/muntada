@extends('layouts.app')
@section('title', 'Report #'.$report->id)
@section('content')
<div class="pageHeader">
    <h1>Report #{{ $report->id }}</h1>
    <div class="pageHeader-actions">
        @foreach(['assigned' => 'Claim', 'resolved' => 'Resolve', 'rejected' => 'Reject', 'open' => 'Reopen'] as $state => $label)
            @if($report->report_state !== $state)
                <form method="POST" action="{{ route('mod.reports.state', $report) }}">@csrf
                    <input type="hidden" name="state" value="{{ $state }}">
                    <button class="button button--small">{{ $label }}</button>
                </form>
            @endif
        @endforeach
    </div>
</div>
<div class="block">
    <div class="block-header">
        Reported {{ class_basename($report->content_type) }} by {{ $report->content_username }}
        <span class="label label--blue">{{ ucfirst($report->report_state) }}</span>
    </div>
    @if($report->content_type === 'post')
        @php $post = \App\Models\Post::find($report->content_id); @endphp
        @if($post)
            <div class="block-body" style="border-bottom:1px solid var(--separator);">
                <div class="message-body">{!! bbcode($post->message) !!}</div>
                <div style="margin-top:8px;"><a href="{{ $post->url() }}" class="button button--small">View in context</a></div>
            </div>
        @endif
    @elseif(in_array($report->content_type, ['profile_post', 'profile_post_comment'], true))
        @php
            $wallContent = $report->content_type === 'profile_post'
                ? \App\Models\ProfilePost::with('profileUser')->find($report->content_id)
                : \App\Models\ProfilePostComment::with('profilePost.profileUser')->find($report->content_id);
            $wallOwner = $report->content_type === 'profile_post'
                ? $wallContent?->profileUser
                : $wallContent?->profilePost?->profileUser;
        @endphp
        @if($wallContent && $wallOwner)
            <div class="block-body" style="border-bottom:1px solid var(--separator);">
                <div class="message-body">{{ bbtext($wallContent->message) }}</div>
                <div style="margin-top:8px;display:flex;gap:8px;align-items:center;">
                    <a href="{{ route('members.show', ['user' => $wallOwner->id, 'slug' => $wallOwner->username, 'tab' => 'posts']) }}" class="button button--small">View on {{ $wallOwner->username }}'s profile</a>
                    @if(user_perm('deleteAnyProfilePost') || auth()->user()?->is_admin)
                        <form method="POST" action="{{ $report->content_type === 'profile_post' ? route('profile-posts.destroy', $report->content_id) : route('profile-posts.comment.destroy', $report->content_id) }}"
                              onsubmit="return confirm('Remove this content?')">@csrf @method('DELETE')
                            <button class="button button--small button--danger"><x-icon name="trash" /> Remove content</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    @endif
    @foreach($report->comments as $comment)
        <div class="memberRow" style="align-items:flex-start;">
            <div class="memberRow-main">
                <strong>{{ $comment->username }}</strong>
                <span style="color:var(--text-tertiary);font-size:12px;"> · {{ $comment->created_at->diffForHumans() }}</span>
                <div style="margin-top:3px;font-size:14px;">{{ $comment->message }}</div>
            </div>
        </div>
    @endforeach
    <div class="block-body" style="border-top:1px solid var(--separator);">
        <form method="POST" action="{{ route('mod.reports.comment', $report) }}">
            @csrf
            <textarea name="message" required maxlength="2000" placeholder="Add a comment…" style="min-height:70px;"></textarea>
            <div style="margin-top:8px;text-align:right;"><button class="button button--primary">Comment</button></div>
        </form>
    </div>
</div>
@endsection
