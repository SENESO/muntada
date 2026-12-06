@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
<div class="pageHeader"><h1>Reset your password</h1></div>
<div class="block" style="max-width:440px;margin:0 auto;">
    <div class="block-body">
        <form method="POST" action="{{ route('password.forgot') }}">
            @csrf
            <div class="formRow">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <button class="button button--primary" style="width:100%;">Send reset link</button>
        </form>
    </div>
</div>
@endsection
