@extends('layouts.app')
@section('title', 'Warn '.$member->username)
@section('content')
<div class="pageHeader"><h1>Warn {{ $member->username }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ route('members.warn', $member) }}">
        @csrf
        @if($postId)<input type="hidden" name="content_type" value="post"><input type="hidden" name="content_id" value="{{ $postId }}">@endif
        <div class="formRow">
            <label>Warning type</label>
            <select name="warning_definition_id" onchange="document.getElementById('customTitle').style.display = this.value ? 'none' : 'block';">
                <option value="">Custom warning</option>
                @foreach($definitions as $definition)
                    <option value="{{ $definition->id }}">{{ $definition->title }} ({{ $definition->points_default }} point{{ $definition->points_default === 1 ? '' : 's' }})</option>
                @endforeach
            </select>
        </div>
        <div class="formRow" id="customTitle">
            <label>Title</label>
            <input name="title" maxlength="100" value="{{ old('title') }}">
        </div>
        <div class="formRow">
            <label>Points</label>
            <input type="number" name="points" value="{{ old('points', 1) }}" min="0" max="100" style="width:90px;">
        </div>
        <div class="formRow">
            <label>Notes (visible to staff and the member)</label>
            <textarea name="notes" maxlength="2000" style="min-height:80px;">{{ old('notes') }}</textarea>
        </div>
        <button class="button button--primary">Issue warning</button>
        <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username]) }}" class="button">Cancel</a>
    </form>
</div></div>
@endsection
