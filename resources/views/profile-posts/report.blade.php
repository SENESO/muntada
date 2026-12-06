@extends('layouts.app')

@section('title', $heading)

@section('content')
<div class="pageHeader"><h1>{{ $heading }}</h1></div>
<div class="block">
    <div class="block-header">You are reporting this</div>
    <div class="block-body" style="color:var(--text-secondary);font-size:14px;">
        <strong>{{ $author }}</strong> wrote:
        <div style="margin-top:6px;">{{ $excerpt }}</div>
    </div>
    <div class="block-body" style="border-top:1px solid var(--separator);">
        <form method="POST" action="{{ $action }}">
            @csrf
            <div class="formRow">
                <label for="message">Why are you reporting this?</label>
                <textarea id="message" name="message" required maxlength="1000" style="min-height:80px;"></textarea>
            </div>
            <button class="button button--primary">Submit report</button>
            <a href="{{ $cancel }}" class="button">Cancel</a>
        </form>
    </div>
</div>
@endsection
