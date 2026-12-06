@extends('layouts.app')

@section('title', 'Two-step verification')

@section('content')
<div class="pageHeader"><h1>Two-step verification</h1></div>
<div class="block" style="max-width:440px;margin:0 auto;">
    <div class="block-body">
        <p class="formHint" style="margin-top:0;">Open your authenticator app and enter the six-digit code for {{ option('boardTitle') }}. The code changes every 30 seconds.</p>
        <form method="POST" action="{{ route('login.two-step.store') }}">
            @csrf
            <div class="formRow">
                <label for="two-step-code">Code</label>
                <input id="two-step-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="24"
                       placeholder="123456" required autofocus class="twoStepInput">
                @error('code')<div class="formError">{{ $message }}</div>@enderror
            </div>
            <div class="formRow">
                <label style="font-weight:400;"><input type="checkbox" name="trust_device" value="1"> Trust this device for {{ \App\Services\TwoFactorService::TRUST_DAYS }} days</label>
            </div>
            <button class="button button--primary" style="width:100%;">Verify and sign in</button>
        </form>
        <p class="formHint" style="text-align:center;margin-bottom:0;">Lost your phone? Enter one of your recovery codes instead. <a href="{{ route('login') }}">Sign in as someone else</a></p>
    </div>
</div>
@endsection
