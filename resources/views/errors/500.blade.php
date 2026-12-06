@extends('layouts.app')
@section('title', 'Something went wrong')
@section('content')
<div class="block" style="max-width:560px;margin:40px auto;">
    <div class="block-body" style="text-align:center;padding:40px;">
        <div style="font-size:44px;"><x-icon name="warning" /></div>
        <h1 style="font-size:20px;margin:12px 0 8px;">Something went wrong</h1>
        <p style="color:var(--text-secondary);">The server could not finish that request. The error has been logged, and an administrator can look at it from the control panel.</p>
        <a href="{{ route('home') }}" class="button button--primary">Back to forums</a>
    </div>
</div>
@endsection
