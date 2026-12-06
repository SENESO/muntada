@extends('layouts.app')

@section('title', 'Post new thread')

@section('content')
@include('partials.breadcrumbs', ['crumbs' => [['title' => $node->title, 'url' => $node->url()], ['title' => 'Post new thread', 'url' => '#']]])

<div class="pageHeader"><h1>Post new thread</h1></div>

<div class="block">
    <div class="block-body">
        <form method="POST" action="{{ route('threads.store', $node) }}">
            @csrf
            <div class="formRow">
                <label for="title">Title</label>
                <div style="display:flex;gap:8px;">
                    @if($prefixes->isNotEmpty())
                        <select name="prefix_id" style="width:auto;">
                            <option value="">No prefix</option>
                            @foreach($prefixes as $prefix)
                                <option value="{{ $prefix->id }}" @selected(old('prefix_id') == $prefix->id)>{{ $prefix->title }}</option>
                            @endforeach
                        </select>
                    @endif
                    <input type="text" id="title" name="title" value="{{ old('title', $draft?->title) }}" maxlength="150" required style="flex:1;">
                </div>
            </div>

            <div class="formRow">
                <label>Message</label>
                @include('partials.editor', [
                    'textareaId' => 'threadMessage',
                    'value' => old('message', $draft?->message),
                    'draftType' => 'thread',
                    'draftKey' => 'node:'.$node->id,
                    'placeholder' => 'Start the discussion…',
                ])
            </div>

            @perm('view')
                <div class="formRow">
                    <label for="tags">Tags <span style="color:var(--text-tertiary);font-weight:400;">(comma separated, optional)</span></label>
                    <input type="text" id="tags" name="tags" value="{{ old('tags') }}" maxlength="200" placeholder="help, question, feedback">
                </div>
            @endperm

            <div class="formRow" style="border:1px solid var(--separator);border-radius:var(--radius-sm);padding:14px;">
                <label style="margin-bottom:10px;"><x-icon name="chart" /> Add a poll <span style="color:var(--text-tertiary);font-weight:400;">(optional)</span></label>
                <input type="text" name="poll[question]" placeholder="Question" style="margin-bottom:8px;" value="{{ old('poll.question') }}">
                @for($i = 0; $i < 6; $i++)
                    <input type="text" name="poll[options][]" placeholder="Option {{ $i + 1 }}" style="margin-bottom:6px;" value="{{ old('poll.options.'.$i) }}">
                @endfor
                <div style="display:flex;gap:12px;flex-wrap:wrap;font-size:13.5px;color:var(--text-secondary);margin-top:6px;">
                    <label>Max choices: <input type="number" name="poll[max_votes]" value="1" min="1" max="15" style="width:64px;"></label>
                    <label>Close after (days): <input type="number" name="poll[close_days]" min="1" max="365" style="width:64px;"></label>
                    <label><input type="checkbox" name="poll[public_votes]" value="1"> Public votes</label>
                    <label><input type="checkbox" name="poll[change_vote]" value="1" checked> Allow vote changes</label>
                </div>
            </div>

            <div class="formRow">
                <label style="font-size:13.5px;color:var(--text-secondary);">
                    <input type="checkbox" name="watch" value="1" checked> Watch this thread (get alerts on replies)
                </label>
            </div>

            <button class="button button--primary">Post thread</button>
        </form>
    </div>
</div>
@endsection
