@extends('layouts.app')
@section('title', 'Watched threads')
@section('content')
<div class="pageHeader"><h1>Watched threads</h1></div>
<div class="block">
    @forelse($watches as $watch)
        @if($watch->thread)
            <div class="threadRow">
                <div class="threadRow-main">
                    <div class="threadRow-title"><a class="title" href="{{ $watch->thread->url() }}">{{ $watch->thread->title }}</a></div>
                    <div class="threadRow-meta">{{ $watch->thread->node->title }} · {{ $watch->thread->reply_count }} replies</div>
                </div>
                <form method="POST" action="{{ route('threads.unwatch', $watch->thread) }}">@csrf @method('DELETE')<button class="button button--small">Unwatch</button></form>
            </div>
        @endif
    @empty
        <div class="emptyState">You are not watching any threads.</div>
    @endforelse
</div>
{{ $watches->links('partials.pagination') }}
@endsection
