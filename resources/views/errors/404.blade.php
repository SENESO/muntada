@extends('layouts.app')
@section('title', 'Not found')
@section('content')
<div class="block" style="max-width:520px;margin:40px auto;">
    <div class="block-body" style="text-align:center;padding:40px;">
        <div style="font-size:44px;"><x-icon name="search" /></div>
        <h1 style="font-size:20px;margin:12px 0 8px;">Page not found</h1>
        <p style="color:var(--text-secondary);">The page you asked for does not exist or may have been moved.</p>
        <a href="{{ route('home') }}" class="button button--primary">Back to forums</a>
    </div>
</div>
@endsection
