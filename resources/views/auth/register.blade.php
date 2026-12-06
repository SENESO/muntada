@extends('layouts.app')

@section('title', 'Register')

@section('content')
<div class="pageHeader"><h1>Create your account</h1></div>
<div class="block" style="max-width:440px;margin:0 auto;">
    <div class="block-body">
        <form method="POST" action="{{ route('register') }}">
            @csrf
            {{-- Honeypot: hidden from humans, irresistible to bots. --}}
            <input type="text" name="website_url" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;">
            <div class="formRow">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" required maxlength="30" pattern="[A-Za-z0-9_]+">
                @error('username')<div class="formError">{{ $message }}</div>@enderror
            </div>
            <div class="formRow">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>
                @error('email')<div class="formError">{{ $message }}</div>@enderror
            </div>
            <div class="formRow">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required minlength="8">
                @error('password')<div class="formError">{{ $message }}</div>@enderror
            </div>
            <div class="formRow">
                <label for="password_confirmation">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required>
            </div>
            <div class="formRow">
                <label for="captcha_answer">Verification: <span id="captchaQuestion">…</span></label>
                <input type="number" id="captcha_answer" name="captcha_answer" required>
                @error('captcha_answer')<div class="formError">{{ $message }}</div>@enderror
            </div>
            <button class="button button--primary" style="width:100%;">Register</button>
        </form>
    </div>
</div>
<script>
fetch('{{ route('register.captcha') }}').then(r => r.json()).then(d => {
    document.getElementById('captchaQuestion').textContent = d.question;
});
</script>
@endsection
