<div class="nodeRow">
    <div class="nodeRow-icon">@if($node->node_type === 'link')<x-icon name="link" />@else<x-icon name="chat" />@endif</div>
    <div class="nodeRow-main">
        <div class="nodeRow-title"><a href="{{ $node->url() }}">{{ $node->title }}</a></div>
        @if($node->description)
            <div class="nodeRow-description">{{ $node->description }}</div>
        @endif
        @if(count($children))
            <div class="nodeRow-sub">
                @foreach($children as $child)
                    <a href="{{ $child['node']->url() }}">{{ $child['node']->title }}</a>
                @endforeach
            </div>
        @endif
    </div>
    @if($node->node_type === 'forum')
        <div class="nodeRow-stats">
            <strong>{{ number_format($node->thread_count) }}</strong>
            Threads
        </div>
        <div class="nodeRow-stats">
            <strong>{{ number_format($node->message_count) }}</strong>
            Messages
        </div>
        <div class="nodeRow-latest">
            @if($node->last_thread_id)
                <a href="{{ route('threads.show', ['thread' => $node->last_thread_id, 'slug' => \Illuminate\Support\Str::slug($node->last_thread_title)]) }}">{{ $node->last_thread_title }}</a>
                <span>{{ $node->last_post_at?->diffForHumans() }} · {{ $node->last_post_username }}</span>
            @else
                <span>No posts yet</span>
            @endif
        </div>
    @endif
</div>
