@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="pageHeader"><h1>Log in</h1></div>
<div class="block" style="max-width:440px;margin:0 auto;">
    <div class="block-body">
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="formRow">
                <label for="login">Username or email</label>
                <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus>
                @error('login')<div class="formError">{{ $message }}</div>@enderror
            </div>
            <div class="formRow">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                @error('password')<div class="formError">{{ $message }}</div>@enderror
            </div>
            <div class="formRow">
                <label style="font-weight:400;"><input type="checkbox" name="remember" value="1"> Stay logged in</label>
            </div>
            <button class="button button--primary" style="width:100%;">Log in</button>
            <div style="text-align:center;margin-top:12px;font-size:13.5px;">
                <a href="{{ route('password.forgot') }}">Forgot your password?</a>
            </div>
        </form>
    </div>
</div>
@endsection
