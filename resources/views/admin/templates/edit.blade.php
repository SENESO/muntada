@extends('layouts.admin')
@section('title', $key)
@section('admin')
<div class="pageHeader">
    <h1 class="templateKey">{{ $key }}</h1>
    <p class="pageHeader-sub">
        @if($modified)
            Edited {{ $record?->updated_at?->format('Y-m-d H:i') }}@if($record?->editor) by {{ $record->editor->username }}@endif. The shipped version is kept and comes back when you revert.
        @else
            This is the shipped template. Saving stores your version and uses it from then on.
        @endif
    </p>
</div>

<div class="block">
    <div class="block-body">
        <form method="POST" action="{{ route('admin.templates.update', $key) }}">
            @csrf
            @method('PUT')
            <textarea class="templateEditor" name="content" spellcheck="false" autocomplete="off">{{ old('content', $content) }}</textarea>
            @error('content')<span class="formError">{{ $message }}</span>@enderror
            <div class="templateActions">
                <button class="button button--primary">Save template</button>
                <a class="button button--small" href="{{ route('admin.templates.index') }}">Back to templates</a>
            </div>
        </form>
    </div>
</div>

@if($modified)
<div class="block">
    <div class="block-header">Revert</div>
    <div class="block-body">
        <p style="margin:0 0 12px;font-size:14px;color:var(--text-secondary);">Reverting drops your version and puts the shipped template back. There is no undo, so copy anything you want to keep first.</p>
        <form method="POST" action="{{ route('admin.templates.revert', $key) }}" onsubmit="return confirm('Revert this template to the shipped version?');">
            @csrf
            <button class="button button--small button--danger">Revert to shipped version</button>
        </form>
    </div>
</div>
@endif
@endsection
