@extends('layouts.app')

@section('title', 'Account banned')

@section('content')
<div class="block" style="max-width:520px;margin:40px auto;">
    <div class="block-body" style="text-align:center;padding:40px;">
        <div style="font-size:44px;"><x-icon name="ban" /></div>
        <h1 style="font-size:20px;margin:12px 0 8px;">Your account has been banned</h1>
        @if($ban)
            <p style="color:var(--text-secondary);">
                {{ $ban->reason ?: 'No reason was given.' }}
            </p>
            <p style="color:var(--text-tertiary);font-size:13px;">
                {{ $ban->end_at ? 'This ban expires '.$ban->end_at->diffForHumans().'.' : 'This ban is permanent.' }}
            </p>
        @endif
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="button">Log out</button>
        </form>
    </div>
</div>
@endsection
