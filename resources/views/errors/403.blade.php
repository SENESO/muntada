@extends('layouts.app')
@section('title', 'Not permitted')
@section('content')
<div class="block" style="max-width:520px;margin:40px auto;">
    <div class="block-body" style="text-align:center;padding:40px;">
        <div style="font-size:44px;"><x-icon name="lock" /></div>
        <h1 style="font-size:20px;margin:12px 0 8px;">You do not have permission to view this page</h1>
        <p style="color:var(--text-secondary);">{{ $exception->getMessage() ?: 'Ask a staff member if you believe this is a mistake.' }}</p>
        <a href="{{ route('home') }}" class="button button--primary">Back to forums</a>
    </div>
</div>
@endsection
