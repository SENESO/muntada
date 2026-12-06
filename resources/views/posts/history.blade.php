@extends('layouts.app')

@section('title', 'Edit history')

@section('content')
<div class="pageHeader">
    <h1>Edit history</h1>
</div>

<div class="block" style="margin-bottom:16px;">
    <div class="block-header">
        <a href="{{ $post->thread->url() }}" style="color:var(--text);">{{ $post->thread->title }}</a>
    </div>
    <div class="block-body" style="font-size:14px;color:var(--text-secondary);">
        Post #{{ $post->position + 1 }} by <strong>{{ $post->username }}</strong>,
        {{ $post->created_at->format('M j, Y · g:i A') }}
    </div>
    <div class="block-body">
        <div style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--text-tertiary);margin-bottom:6px;">Current version</div>
        <div class="message-body">{!! bbcode($post->message) !!}</div>
    </div>
</div>

<div class="block">
    <div class="block-header">Previous versions ({{ $edits->count() }})</div>
    @forelse($edits as $edit)
        <div class="block-body" style="border-bottom:1px solid var(--separator);">
            <div style="font-size:13px;color:var(--text-tertiary);margin-bottom:8px;">
                Edited by <strong style="color:var(--text-secondary);">{{ $edit->user->username ?? 'a deleted member' }}</strong>
                · {{ $edit->created_at->format('M j, Y · g:i A') }}
                @if($edit->reason) · {{ $edit->reason }} @endif
            </div>
            <div style="color:var(--text-secondary);font-size:14px;white-space:pre-wrap;">{{ bbtext($edit->old_message) }}</div>
        </div>
    @empty
        <div class="emptyState">This message has not been edited.</div>
    @endforelse
</div>
@endsection
