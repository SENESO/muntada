@extends('layouts.app')

@section('title', $node->title)
@section('meta_description', $node->description ?? $node->title)

@section('content')
@include('partials.breadcrumbs', ['crumbs' => [['title' => $node->title, 'url' => $node->url()]]])

<div class="pageHeader">
    <h1>{{ $node->title }}</h1>
    <div class="pageHeader-actions">
        @nodeperm($node, 'postThread')
            <a href="{{ route('threads.create', $node) }}" class="button button--primary">+ Post new thread</a>
        @endnodeperm
        @auth
            <form method="POST" action="{{ route('forums.watch', $node) }}">
                @csrf
                @if($watching ?? false)
                    @method('DELETE')
                    <button class="button button--small">Unwatch forum</button>
                @else
                    <button class="button button--small"><x-icon name="eye" /> Watch forum</button>
                @endif
            </form>
        @endauth
    </div>
</div>

@if($node->description)
    <p style="color:var(--text-secondary);margin-top:-6px;">{{ $node->description }}</p>
@endif

@if($subForums->isNotEmpty())
    <div class="block">
        <div class="block-header">Sub-forums</div>
        @foreach($subForums as $child)
            @include('forums._node', ['node' => $child, 'children' => []])
        @endforeach
    </div>
@endif

@if($prefixes->isNotEmpty())
    <div style="margin-bottom:12px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
        <span style="font-size:13px;color:var(--text-secondary);">Filter:</span>
        <a href="{{ $node->url() }}" class="label {{ !request('prefix_id') ? 'label--blue' : 'label--gray' }}">All</a>
        @foreach($prefixes as $prefix)
            <a href="{{ $node->url(['prefix_id' => $prefix->id]) }}" class="label {{ request('prefix_id') == $prefix->id ? $prefix->css_class : 'label--gray' }}">{{ $prefix->title }}</a>
        @endforeach
    </div>
@endif

<div class="block">
    <div class="block-header">
        <span>Threads</span>
        <span style="font-weight:400;text-transform:none;letter-spacing:0;">
            Sort:
            <a href="{{ $node->url(['sort' => 'activity']) }}">Activity</a> ·
            <a href="{{ $node->url(['sort' => 'replies']) }}">Replies</a> ·
            <a href="{{ $node->url(['sort' => 'views']) }}">Views</a> ·
            <a href="{{ $node->url(['sort' => 'created']) }}">Newest</a>
        </span>
    </div>

    @if($redirects->isNotEmpty())
        @foreach($redirects as $redirect)
            <div class="threadRow" style="opacity:0.6;">
                <div class="threadRow-main">
                    <div class="threadRow-title"><x-icon name="arrow-right" /> <a class="title" href="{{ $redirect->thread->url() }}">Moved: {{ $redirect->thread->title }}</a></div>
                </div>
            </div>
        @endforeach
    @endif

    @forelse($threads as $thread)
        @include('partials.thread-row', ['thread' => $thread, 'context' => 'forum'])
    @empty
        <div class="emptyState">
            <div class="emptyState-icon"><x-icon name="chat" /></div>
            No threads yet. Be the first to start one.
        </div>
    @endforelse
</div>

{{ $threads->links('partials.pagination') }}
@endsection
