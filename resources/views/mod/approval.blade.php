@extends('layouts.app')
@section('title', 'Approval queue')
@section('content')
<div class="pageHeader"><h1>Approval queue</h1></div>
<form method="POST" action="{{ route('mod.approval.handle') }}">
    @csrf
    <div class="block">
        <div class="block-header">Threads awaiting approval ({{ $threads->count() }})</div>
        @forelse($threads as $thread)
            <div class="memberRow" style="align-items:flex-start;">
                <input type="checkbox" name="threads[]" value="{{ $thread->id }}" style="margin-top:4px;" aria-label="Select {{ $thread->title }}">
                <div class="memberRow-main">
                    <a href="{{ $thread->url() }}" style="font-weight:600;color:var(--text);">{{ $thread->title }}</a>
                    <div style="color:var(--text-secondary);font-size:12.5px;">by {{ $thread->username }} in {{ $thread->node->title }} · {{ $thread->created_at->diffForHumans() }}</div>
                </div>
                <button class="button button--small button--primary" formaction="{{ route('mod.approval.thread.approve', $thread) }}">Approve</button>
                <button class="button button--small button--danger" formaction="{{ route('mod.approval.thread.delete', $thread) }}" onclick="return confirm('Delete this thread?')">Delete</button>
            </div>
        @empty
            <div class="emptyState"><x-icon name="check" /> Queue is clear.</div>
        @endforelse
    </div>
    <div class="block">
        <div class="block-header">Posts awaiting approval ({{ $posts->count() }})</div>
        @forelse($posts as $post)
            <div class="memberRow" style="align-items:flex-start;">
                <input type="checkbox" name="posts[]" value="{{ $post->id }}" style="margin-top:4px;" aria-label="Select post in {{ $post->thread->title }}">
                <div class="memberRow-main">
                    <a href="{{ $post->url() }}" style="font-weight:600;color:var(--text);">{{ $post->thread->title }}</a>
                    <div style="color:var(--text-secondary);font-size:13px;margin:3px 0;">{{ \Illuminate\Support\Str::limit(bbtext($post->message), 200) }}</div>
                    <div style="color:var(--text-tertiary);font-size:12px;">by {{ $post->username }} · {{ $post->created_at->diffForHumans() }}</div>
                </div>
                <button class="button button--small button--primary" formaction="{{ route('mod.approval.post.approve', $post) }}">Approve</button>
                <button class="button button--small button--danger" formaction="{{ route('mod.approval.post.delete', $post) }}" onclick="return confirm('Delete this post?')">Delete</button>
            </div>
        @empty
            <div class="emptyState"><x-icon name="check" /> Queue is clear.</div>
        @endforelse
    </div>
    @if($threads->isNotEmpty() || $posts->isNotEmpty())
        <div class="block">
            <div class="block-body" style="display:flex;gap:8px;align-items:center;">
                <button class="button button--primary" name="action" value="approve">Approve selected</button>
                <button class="button button--danger" name="action" value="delete" onclick="return confirm('Delete the selected items?')">Delete selected</button>
                <span style="color:var(--text-tertiary);font-size:13px;">Tick the items you want, then choose an action.</span>
            </div>
        </div>
    @endif
</form>
@endsection
