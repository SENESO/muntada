@extends('layouts.app')
@section('title', 'Briefly unavailable')
@section('content')
<div class="block" style="max-width:560px;margin:40px auto;">
    <div class="block-body" style="text-align:center;padding:40px;">
        <div style="font-size:44px;"><x-icon name="wrench" /></div>
        <h1 style="font-size:20px;margin:12px 0 8px;">The board is briefly unavailable</h1>
        <p style="color:var(--text-secondary);">We are doing maintenance or the server is restarting. Please try again in a moment.</p>
    </div>
</div>
@endsection
