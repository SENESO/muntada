@extends('layouts.app')
@php
    $terms = collect(preg_split('/\s+/', trim((string) $query)))
        ->map(fn ($t) => trim($t, '#“”"\''))
        ->filter(fn ($t) => mb_strlen($t) > 1)
        ->unique()
        ->values();
    $highlight = function (string $text) use ($terms) {
        $safe = e($text);
        if ($terms->isEmpty()) {
            return $safe;
        }
        $pattern = '/('.implode('|', $terms->map(fn ($t) => preg_quote(e($t), '/'))->all()).')/iu';
        return preg_replace($pattern, '<mark>$1</mark>', $safe);
    };
@endphp
@section('title', 'Search')
@section('content')
<div class="pageHeader"><h1>Search</h1></div>
<div class="block">
    <div class="block-body">
        <form method="GET" action="{{ route('search.index') }}">
            @if($thread)
                <input type="hidden" name="thread" value="{{ $thread->id }}">
                <div class="searchScopeNote">Searching inside <a href="{{ $thread->url() }}">{{ $thread->title }}</a> · <a href="{{ route('search.index', array_filter(['q' => $query && !str_starts_with($query, '#') ? $query : null])) }}">search everywhere instead</a></div>
            @endif
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <input type="text" name="q" value="{{ $query && !str_starts_with($query, '#') ? $query : '' }}" placeholder="Search…" style="flex:1;min-width:220px;" aria-label="Search words">
                <select name="type" style="width:auto;">
                    <option value="posts" @selected($type === 'posts')>Posts</option>
                    <option value="titles" @selected($type === 'titles')>Thread titles only</option>
                </select>
                <select name="node" style="width:auto;">
                    <option value="">Every forum</option>
                    @foreach($nodes as $node)
                        <option value="{{ $node->id }}" @selected($nodeId === $node->id)>{{ $node->title }}</option>
                    @endforeach
                </select>
                <div class="chipField searchAuthorField" data-recipient-field data-chip-single data-lookup-url="{{ route('members.lookup') }}">
                    <div class="chipList" data-chip-list>
                        @if($authorName !== '')
                            <span class="recipientChip" data-chip data-username="{{ $authorName }}">
                                <span class="recipientChip-name">{{ $authorName }}</span>
                                <button type="button" class="recipientChip-remove" data-chip-remove aria-label="Remove {{ $authorName }}">&times;</button>
                            </span>
                        @endif
                        <input type="text" class="chipField-input" data-chip-input autocomplete="off" placeholder="Any member" aria-label="Only posts by this member">
                    </div>
                    <div class="chipMenu" data-chip-menu hidden></div>
                </div>
                <input type="hidden" name="author" data-chip-value value="{{ $authorName }}">
                <button class="button button--primary">Search</button>
            </div>
        </form>
    </div>
</div>

@if($authorMissing)
    <div class="block"><div class="emptyState">No member called “{{ $authorName }}”. Check the spelling and search again.</div></div>
@endif

@if($results !== null)
    <div class="block">
        <div class="block-header searchSummary">
            <span>
                @if($results->total())
                    {{ $results->total() }} {{ \Illuminate\Support\Str::plural('result', $results->total()) }} for “{{ $query }}”
                @else
                    No results for “{{ $query }}”
                @endif
            </span>
            <span class="searchTiming">{{ $elapsed }} ms</span>
        </div>
        @forelse($results as $result)
            @if($type === 'posts' && isset($result->thread))
                <div class="memberRow" style="align-items:flex-start;">
                    <img src="{{ $result->user?->avatarUrl() }}" class="avatar" alt="">
                    <div class="memberRow-main">
                        <a href="{{ $result->url() }}" style="font-weight:600;color:var(--text);">{{ $result->thread->title }}</a>
                        <div class="searchSnippet" style="color:var(--text-secondary);font-size:13px;margin:3px 0;">{!! $highlight(\Illuminate\Support\Str::limit(bbtext($result->message), 220)) !!}</div>
                        <div style="color:var(--text-tertiary);font-size:12px;">{{ $result->username }} · {{ $result->created_at->diffForHumans() }} · {{ $result->thread->node->title }}</div>
                    </div>
                </div>
            @else
                <div class="threadRow">
                    <div class="threadRow-main">
                        <div class="threadRow-title">
                            @if($result->prefix)<span class="label {{ $result->prefix->css_class }}">{{ $result->prefix->title }}</span>@endif
                            <a class="title" href="{{ $result->url() }}">{!! $highlight($result->title) !!}</a>
                        </div>
                        <div class="threadRow-meta">{{ $result->username }} · {{ $result->created_at->diffForHumans() }} · {{ $result->reply_count }} replies</div>
                    </div>
                </div>
            @endif
        @empty
            <div class="emptyState">Nothing matched your search.</div>
        @endforelse
    </div>
    {{ $results->links('partials.pagination') }}
@endif
@endsection
