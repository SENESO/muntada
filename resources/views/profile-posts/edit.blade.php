@extends('layouts.app')

@section('title', $heading)

@section('content')
<div class="pageHeader"><h1>{{ $heading }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $action }}">
        @csrf
        @method('PUT')
        <textarea name="message" maxlength="{{ $maxlength }}" required style="min-height:90px;">{{ old('message', $value) }}</textarea>
        @error('message')<div style="color:var(--danger);font-size:13px;margin-top:6px;">{{ $message }}</div>@enderror
        <div style="margin-top:12px;">
            <button class="button button--primary">Save changes</button>
            <a href="{{ $cancel }}" class="button">Cancel</a>
        </div>
    </form>
</div></div>
@endsection
