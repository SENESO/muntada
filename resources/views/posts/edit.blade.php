@extends('layouts.app')

@section('title', 'Edit post')

@section('content')
<div class="pageHeader"><h1>Edit post</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ route('posts.update', $post) }}">
        @csrf @method('PUT')
        @include('partials.editor', ['textareaId' => 'editMessage', 'value' => old('message', $post->message)])
        <div style="margin-top:12px;">
            <button class="button button--primary">Save changes</button>
            <a href="{{ $post->url() }}" class="button">Cancel</a>
        </div>
    </form>
</div></div>
@endsection
