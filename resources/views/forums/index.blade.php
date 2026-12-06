@extends('layouts.app')

@section('title', 'Forums')

@section('content')
<div class="layout-columns" style="margin-top:14px;">
    <div class="layout-main">
        @foreach($tree as $entry)
            @if($entry['node']->node_type === 'category')
                <div class="block" id="category-{{ $entry['node']->id }}">
                    <div class="block-header">{{ $entry['node']->title }}</div>
                    @forelse($entry['children'] as $child)
                        @include('forums._node', ['node' => $child['node'], 'children' => $child['children']])
                    @empty
                        <div class="emptyState">No forums in this category yet.</div>
                    @endforelse
                </div>
            @else
                <div class="block">
                    @include('forums._node', ['node' => $entry['node'], 'children' => $entry['children']])
                </div>
            @endif
        @endforeach
    </div>

    <aside class="layout-sidebar">
        <div class="block">
            <div class="block-header">Community stats</div>
            <div class="block-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <div style="font-size:22px;font-weight:700;">{{ number_format($stats['threads']) }}</div>
                    <div style="color:var(--text-secondary);font-size:12.5px;">Threads</div>
                </div>
                <div>
                    <div style="font-size:22px;font-weight:700;">{{ number_format($stats['messages']) }}</div>
                    <div style="color:var(--text-secondary);font-size:12.5px;">Messages</div>
                </div>
                <div>
                    <div style="font-size:22px;font-weight:700;">{{ number_format($stats['members']) }}</div>
                    <div style="color:var(--text-secondary);font-size:12.5px;">Members</div>
                </div>
                @if($stats['latest'])
                    <div>
                        <div style="font-weight:600;font-size:14px;">
                            <a href="{{ route('members.show', ['user' => $stats['latest']->id, 'slug' => $stats['latest']->username]) }}">{{ $stats['latest']->username }}</a>
                        </div>
                        <div style="color:var(--text-secondary);font-size:12.5px;">Newest member</div>
                    </div>
                @endif
            </div>
        </div>

        @if($online->isNotEmpty())
            <div class="block">
                <div class="block-header">Members online · {{ $online->count() }}</div>
                <div class="block-body onlineList">
                    @foreach($online as $member)
                        <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username]) }}" style="color:var(--text);">{{ $member->username }}</a>@if(!$loop->last),@endif
                    @endforeach
                </div>
            </div>
        @endif
    </aside>
</div>
@endsection
