@extends('layouts.app')

@section('title', 'Watched forums')

@section('content')
<div class="pageHeader"><h1>Watched forums</h1></div>
<div class="block">
    @forelse($watches as $watch)
        @if($watch->node)
            <div class="threadRow">
                <div class="threadRow-main">
                    <div class="threadRow-title"><a class="title" href="{{ $watch->node->url() }}">{{ $watch->node->title }}</a></div>
                    <div class="threadRow-meta">
                        {{ $watch->node->thread_count }} threads · {{ $watch->node->message_count }} messages
                        @if($watch->email_notify) · email notifications on @endif
                    </div>
                </div>
                <form method="POST" action="{{ route('forums.unwatch', $watch->node) }}">@csrf @method('DELETE')<button class="button button--small">Unwatch</button></form>
            </div>
        @endif
    @empty
        <div class="emptyState">You are not watching any forums yet. Open a forum and use "Watch forum".</div>
    @endforelse
</div>
{{ $watches->links('partials.pagination') }}
@endsection
