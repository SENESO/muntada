@extends('layouts.app')

@section('title', 'Edit thread')

@section('content')
<div class="pageHeader"><h1>Edit thread</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ route('threads.update', $thread) }}">
        @csrf @method('PUT')
        <div class="formRow">
            <label for="title">Title</label>
            <div style="display:flex;gap:8px;">
                @if($prefixes->isNotEmpty())
                    <select name="prefix_id" style="width:auto;">
                        <option value="">No prefix</option>
                        @foreach($prefixes as $prefix)
                            <option value="{{ $prefix->id }}" @selected(old('prefix_id', $thread->prefix_id) == $prefix->id)>{{ $prefix->title }}</option>
                        @endforeach
                    </select>
                @endif
                <input type="text" id="title" name="title" value="{{ old('title', $thread->title) }}" maxlength="150" required style="flex:1;">
            </div>
        </div>
        <div class="formRow">
            <label for="tags">Tags</label>
            <input type="text" id="tags" name="tags" value="{{ old('tags', $thread->tags->pluck('tag')->join(', ')) }}" maxlength="200">
        </div>
        <button class="button button--primary">Save changes</button>
        <a href="{{ $thread->url() }}" class="button">Cancel</a>
    </form>
</div></div>
@endsection
