@extends('layouts.app')

@section('title', 'Choose a new password')

@section('content')
<div class="pageHeader"><h1>Choose a new password</h1></div>
<div class="block" style="max-width:440px;margin:0 auto;">
    <div class="block-body">
        <form method="POST" action="{{ route('password.reset') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">
            <div class="formRow">
                <label for="password">New password</label>
                <input type="password" id="password" name="password" required minlength="8">
                @error('password')<div class="formError">{{ $message }}</div>@enderror
            </div>
            <div class="formRow">
                <label for="password_confirmation">Confirm new password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required>
            </div>
            <button class="button button--primary" style="width:100%;">Update password</button>
        </form>
    </div>
</div>
@endsection
