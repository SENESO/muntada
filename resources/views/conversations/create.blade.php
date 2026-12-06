@extends('layouts.app')
@section('title', 'New conversation')
@section('content')
<div class="pageHeader"><h1>Start a conversation</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ route('conversations.store') }}">
        @csrf
        <div class="formRow">
            <label for="recipientInput">Recipients</label>
            <div class="chipField" data-recipient-field data-chip-required data-lookup-url="{{ route('members.lookup') }}">
                <div class="chipList" data-chip-list>
                    @foreach(array_filter(array_map('trim', explode(',', (string) old('recipients', request('recipients'))))) as $name)
                        <span class="recipientChip" data-chip data-username="{{ $name }}">
                            <span class="recipientChip-name">{{ $name }}</span>
                            <button type="button" class="recipientChip-remove" data-chip-remove aria-label="Remove {{ $name }}">&times;</button>
                        </span>
                    @endforeach
                    <input id="recipientInput" type="text" class="chipField-input" data-chip-input autocomplete="off"
                           placeholder="Start typing a username" aria-describedby="recipientHelp">
                </div>
                <div class="chipMenu" data-chip-menu hidden></div>
            </div>
            <input type="hidden" name="recipients" data-chip-value value="{{ old('recipients', request('recipients')) }}">
            <div class="formHint" id="recipientHelp" data-chip-status>Type at least two letters and pick a member. Only people you add here can read the conversation.</div>
            @error('recipients')<div class="formError">{{ $message }}</div>@enderror
        </div>
        <div class="formRow">
            <label>Subject</label>
            <input name="title" value="{{ old('title', $draft?->title) }}" required maxlength="150">
        </div>
        <div class="formRow">
            <label>Message</label>
            @include('partials.editor', ['textareaId' => 'conversationMessage', 'value' => old('message', $draft?->message), 'draftType' => 'conversation', 'draftKey' => 'new'])
        </div>
        <button class="button button--primary">Start conversation</button>
    </form>
</div></div>
@endsection
