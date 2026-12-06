@extends('layouts.app')
@section('title', 'Merge thread')
@section('content')
<div class="pageHeader"><h1>Merge “{{ $thread->title }}”</h1></div>
<div class="block"><div class="block-body">
    <p style="color:var(--text-secondary);font-size:14px;">All posts from this thread move into the target thread, and this thread is removed. A redirect notice is left behind.</p>
    <form method="POST" action="{{ route('threads.merge', $thread) }}">
        @csrf
        <div class="formRow">
            <label>Target thread URL</label>
            <input name="target" placeholder="{{ url('/threads/123-example') }}" required>
            @error('target')<div class="formError">{{ $message }}</div>@enderror
        </div>
        <button class="button button--primary">Merge</button>
        <a href="{{ $thread->url() }}" class="button">Cancel</a>
    </form>
</div></div>
@endsection
