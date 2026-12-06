@extends('layouts.app')
@section('title', 'Bookmarks')
@section('content')
<div class="pageHeader"><h1>Bookmarks</h1></div>
<div class="block">
    @forelse($bookmarks as $bookmark)
        @php $post = \App\Models\Post::with('thread')->find($bookmark->content_id); @endphp
        @if($post)
            <div class="memberRow">
                <div class="memberRow-main">
                    <a href="{{ $post->url() }}" style="font-weight:600;color:var(--text);">{{ $post->thread->title }}</a>
                    <div style="color:var(--text-secondary);font-size:12.5px;">Post by {{ $post->username }} · {{ $bookmark->created_at->diffForHumans() }}</div>
                </div>
                <form method="POST" action="{{ route('posts.bookmark', $post) }}">@csrf<button class="button button--small">Remove</button></form>
            </div>
        @endif
    @empty
        <div class="emptyState">No bookmarks yet. Use the <x-icon name="bookmark" /> button on any post.</div>
    @endforelse
</div>
{{ $bookmarks->links('partials.pagination') }}
@endsection
