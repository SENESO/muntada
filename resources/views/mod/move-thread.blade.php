@extends('layouts.app')
@section('title', 'Move thread')
@section('content')
<div class="pageHeader"><h1>Move “{{ $thread->title }}”</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ route('threads.move', $thread) }}">
        @csrf
        <div class="formRow">
            <label>Destination forum</label>
            <select name="node_id">
                @foreach($nodes as $node)
                    <option value="{{ $node->id }}" @selected($node->id === $thread->node_id)>{{ $node->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow"><label style="font-weight:400;"><input type="checkbox" name="redirect" value="1"> Leave a redirect notice for 30 days</label></div>
        <button class="button button--primary">Move thread</button>
        <a href="{{ $thread->url() }}" class="button">Cancel</a>
    </form>
</div></div>
@endsection
