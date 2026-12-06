@extends('layouts.app')

@section('title', 'Report post')

@section('content')
<div class="pageHeader"><h1>Report post</h1></div>
<div class="block">
    <div class="block-header">You are reporting this message</div>
    <div class="block-body" style="color:var(--text-secondary);font-size:14px;">
        <strong>{{ $post->username }}</strong> wrote in <em>{{ $post->thread->title }}</em>:
        <div style="margin-top:6px;">{{ \Illuminate\Support\Str::limit(bbtext($post->message), 200) }}</div>
    </div>
    <div class="block-body" style="border-top:1px solid var(--separator);">
        <form method="POST" action="{{ route('posts.report', $post) }}">
            @csrf
            <div class="formRow">
                <label for="message">Why are you reporting this?</label>
                <textarea id="message" name="message" required maxlength="1000" style="min-height:80px;"></textarea>
            </div>
            <button class="button button--primary">Submit report</button>
            <a href="{{ $post->url() }}" class="button">Cancel</a>
        </form>
    </div>
</div>
@endsection
