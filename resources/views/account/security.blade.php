@extends('layouts.app')
@section('title', 'Security')
@section('content')
<div class="pageHeader">
    <div>
        <h1>Security</h1>
        <p class="pageHeader-meta">Two-step verification, the devices you trust, and the last times your account was signed in to.</p>
    </div>
</div>

<div class="layout-columns">
    <div class="layout-main">
        <div class="block">
            <div class="block-header">Two-step verification</div>
            <div class="block-body">
                @if($recoveryCodes)
                    <div class="securityCodes">
                        <p class="securityCodes-title">Your recovery codes</p>
                        <p class="securityCodes-note">Each code works once, and they are shown only this time. Print them or save them somewhere you can reach without your phone.</p>
                        <div class="securityCodes-grid">
                            @foreach($recoveryCodes as $code)
                                <code>{{ $code }}</code>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($user->hasTwoFactor())
                    <p class="securityState">Two-step verification is <strong>on</strong>. You are asked for a code from your authenticator app after your password, except on devices you have trusted below.</p>
                    <p class="formHint">{{ $codesLeft }} recovery {{ Str::plural('code', $codesLeft) }} left.</p>

                    <form method="POST" action="{{ route('account.security.recovery-codes') }}" class="securityForm">
                        @csrf
                        <div class="formRow">
                            <label for="regen-password">New recovery codes</label>
                            <input type="password" id="regen-password" name="password" placeholder="Your current password" required autocomplete="current-password">
                            @error('password')<span class="formError">{{ $message }}</span>@enderror
                        </div>
                        <button class="button button--small">Replace my recovery codes</button>
                    </form>

                    <form method="POST" action="{{ route('account.security.disable') }}" class="securityForm securityForm--danger">
                        @csrf
                        @method('DELETE')
                        <div class="formRow">
                            <label for="disable-password">Turn it off</label>
                            <input type="password" id="disable-password" name="password" placeholder="Your current password" required autocomplete="current-password">
                        </div>
                        <button class="button button--small button--danger">Turn off two-step verification</button>
                    </form>
                @elseif($setupSecret)
                    <p class="securityState">Add this key to your authenticator app, then enter the code it shows to finish.</p>
                    <div class="securitySecret">{{ trim(chunk_split($setupSecret, 4, ' ')) }}</div>
                    <p class="formHint">In Google Authenticator, 1Password, Authy or any other app, choose "Add account", then "Enter a setup key". Or open this link on the device that has the app:</p>
                    <p class="formHint securityUri"><a href="{{ $provisioningUri }}">{{ $provisioningUri }}</a></p>

                    <form method="POST" action="{{ route('account.security.confirm') }}" class="securityForm">
                        @csrf
                        <div class="formRow">
                            <label for="confirm-code">Code from the app</label>
                            <input id="confirm-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="123456" required autofocus>
                            @error('code')<span class="formError">{{ $message }}</span>@enderror
                        </div>
                        <div class="securityForm-actions">
                            <button class="button button--primary">Turn on two-step verification</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('account.security.cancel') }}" class="securityCancel">
                        @csrf
                        <button class="button button--small">Cancel</button>
                    </form>
                @else
                    <p class="securityState">Two-step verification is <strong>off</strong>. With it on, someone who learns your password still needs the code from your phone.</p>
                    <form method="POST" action="{{ route('account.security.start') }}">
                        @csrf
                        <button class="button button--primary">Set up two-step verification</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="block">
            <div class="block-header">Trusted devices</div>
            @if($devices->isEmpty())
                <div class="block-body securityEmpty">No devices are trusted. A trusted device skips the code step for {{ \App\Services\TwoFactorService::TRUST_DAYS }} days.</div>
            @else
                <div class="securityList">
                    @foreach($devices as $device)
                        <div class="securityList-row">
                            <div>
                                <span class="securityList-title">{{ $device->label ?: 'Browser' }}</span>
                                <span class="securityList-meta">{{ $device->ip_address }} · trusted until {{ $device->expires_at->format('j M Y') }}@if($device->last_used_at) · last used {{ $device->last_used_at->diffForHumans() }}@endif</span>
                            </div>
                            <form method="POST" action="{{ route('account.security.devices.revoke', $device) }}">
                                @csrf
                                @method('DELETE')
                                <button class="button button--small">Revoke</button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <div class="block-body">
                    <form method="POST" action="{{ route('account.security.devices.revoke-all') }}">
                        @csrf
                        @method('DELETE')
                        <button class="button button--small">Revoke all devices</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="block">
            <div class="block-header">Recent sign-ins</div>
            @if($logins->isEmpty())
                <div class="block-body securityEmpty">No sign-ins recorded yet.</div>
            @else
                <div class="securityList">
                    @foreach($logins as $login)
                        <div class="securityList-row">
                            <div>
                                <span class="securityList-title">{{ $login->created_at?->format('j M Y, H:i') }}</span>
                                <span class="securityList-meta">{{ $login->ip_address }} · {{ \Illuminate\Support\Str::limit($login->user_agent, 70) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <aside class="layout-sidebar">
        <div class="block">
            <div class="adminNav">
                <a href="{{ route('account.index') }}">Account details</a>
                <a href="{{ route('account.security') }}" class="is-active">Security</a>
                <a href="{{ route('account.alerts') }}">Alerts</a>
                <a href="{{ route('account.following') }}">Following</a>
                <a href="{{ route('account.ignoring') }}">Ignoring</a>
                <a href="{{ route('account.bookmarks') }}">Bookmarks</a>
                <a href="{{ route('account.watched') }}">Watched threads</a>
                <a href="{{ route('account.watched-forums') }}">Watched forums</a>
                <a href="{{ route('members.warnings', $user) }}">My warnings</a>
            </div>
        </div>
    </aside>
</div>
@endsection
