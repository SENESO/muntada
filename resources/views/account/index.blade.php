@extends('layouts.app')
@section('title', 'Account settings')
@section('content')
<div class="pageHeader"><h1>Account settings</h1></div>
<div class="layout-columns">
    <div class="layout-main">
        <div class="block">
            <div class="block-header">Profile details</div>
            <div class="block-body">
                <form method="POST" action="{{ route('account.details') }}">
                    @csrf
                    <div class="formRow"><label>Custom title</label><input name="custom_title" value="{{ old('custom_title', $user->custom_title) }}" maxlength="100"></div>
                    <div class="formRow"><label>Location</label><input name="location" value="{{ old('location', $user->location) }}" maxlength="100"></div>
                    <div class="formRow"><label>Website</label><input name="website" type="url" value="{{ old('website', $user->website) }}" maxlength="150"></div>
                    <div class="formRow"><label>About you</label><textarea name="about" maxlength="2000" style="min-height:80px;">{{ old('about', $user->about) }}</textarea></div>
                    <div class="formRow"><label style="font-weight:400;"><input type="checkbox" name="show_online" value="1" @checked($user->show_online)> Show when I am online</label></div>
                    <button class="button button--primary">Save details</button>
                </form>
            </div>
        </div>

        <div class="block">
            <div class="block-header">Avatar</div>
            <div class="block-body" style="display:flex;gap:16px;align-items:center;">
                <img src="{{ $user->avatarUrl() }}" class="avatar avatar--large" style="width:72px;height:72px;" alt="">
                <form method="POST" action="{{ route('account.avatar') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="avatar" accept="image/*" required>
                    <div style="margin-top:8px;"><button class="button button--small button--primary">Upload</button></div>
                </form>

                <form method="POST" action="{{ route('account.cover') }}" enctype="multipart/form-data" style="margin-top:18px;">
                    @csrf
                    <div class="formRow">
                        <label for="cover">Profile cover</label>
                        @if(auth()->user()->coverUrl())
                            <div style="margin-bottom:8px;"><img src="{{ auth()->user()->coverUrl() }}" alt="" style="width:100%;max-width:420px;border-radius:10px;"></div>
                        @endif
                        <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp" required>
                        <div class="formHint">A wide banner, 1200 x 300 is ideal. JPEG, PNG or WebP up to 4 MB.</div>
                    </div>
                    <button class="button button--primary">Upload cover</button>
                </form>
                @if(auth()->user()->cover_path)
                    <form method="POST" action="{{ route('account.cover.remove') }}" style="margin-top:8px;">
                        @csrf @method('DELETE')
                        <button class="button button--small">Remove cover</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="block">
            <div class="block-header">Signature</div>
            <div class="block-body">
                <form method="POST" action="{{ route('account.signature') }}">
                    @csrf
                    <textarea name="signature" maxlength="1000" style="min-height:70px;">{{ old('signature', $user->signature) }}</textarea>
                    <div style="margin-top:8px;"><button class="button button--primary">Save signature</button></div>
                </form>
            </div>
        </div>

        <div class="block">
            <div class="block-header">Change password</div>
            <div class="block-body">
                <form method="POST" action="{{ route('account.password') }}">
                    @csrf
                    <div class="formRow"><label>Current password</label><input type="password" name="current_password" required>@error('current_password')<div class="formError">{{ $message }}</div>@enderror</div>
                    <div class="formRow"><label>New password</label><input type="password" name="password" required minlength="8">@error('password')<div class="formError">{{ $message }}</div>@enderror</div>
                    <div class="formRow"><label>Confirm new password</label><input type="password" name="password_confirmation" required></div>
                    <button class="button button--primary">Change password</button>
                </form>
            </div>
        </div>
    </div>

    <aside class="layout-sidebar">
        <div class="block">
            <div class="adminNav">
                <a href="{{ route('account.index') }}" class="is-active">Account details</a>
                <a href="{{ route('account.security') }}">Security</a>
                <a href="{{ route('account.alerts') }}">Alerts</a>
                <a href="{{ route('account.following') }}">Following</a>
                <a href="{{ route('account.ignoring') }}">Ignoring</a>
                <a href="{{ route('account.bookmarks') }}">Bookmarks</a>
                <a href="{{ route('account.watched') }}">Watched threads</a>
                <a href="{{ route('account.watched-forums') }}">Watched forums</a>
                <a href="{{ route('members.warnings', $user) }}">My warnings</a>
            </div>
        </div>
        <div class="block">
            <div class="block-header">Alert preferences</div>
            <div class="block-body">
                <form method="POST" action="{{ route('account.preferences') }}">
                    @csrf
                    <p style="margin:0 0 8px;font-size:13px;color:var(--textMuted)">In-app alerts</p>
                    @foreach(['reply' => 'Replies to watched threads', 'mention' => 'Mentions', 'quote' => 'Quotes of your posts', 'reaction' => 'Reactions to your posts', 'follow' => 'New followers', 'profile_post' => 'Profile posts'] as $action => $label)
                        <label style="display:block;font-weight:400;font-size:13.5px;margin-bottom:6px;">
                            <input type="checkbox" name="enabled[]" value="post_{{ $action }}" @checked(!in_array('post_'.$action, $user->alert_optouts['optouts'] ?? []))> {{ $label }}
                        </label>
                    @endforeach
                    <p style="margin:14px 0 8px;font-size:13px;color:var(--textMuted)">Email</p>
                    <label style="display:block;font-weight:400;font-size:13.5px;margin-bottom:6px;">
                        <input type="checkbox" name="enabled[]" value="email" @checked(!in_array('email', $user->alert_optouts['optouts'] ?? []))> Email me about replies, mentions and new messages
                    </label>
                    <p style="margin:14px 0 8px;font-size:13px;color:var(--textMuted)">Profile posts</p>
                    <label style="display:block;font-weight:400;font-size:13.5px;margin-bottom:6px;">
                        <select name="profile_post_privacy">
                            <option value="anyone" @selected(($user->profile_post_privacy ?? 'anyone') === 'anyone')>Anyone may post on my profile</option>
                            <option value="followed" @selected(($user->profile_post_privacy ?? 'anyone') === 'followed')>Only people I follow may post on my profile</option>
                            <option value="nobody" @selected(($user->profile_post_privacy ?? 'anyone') === 'nobody')>Nobody may post on my profile</option>
                        </select>
                    </label>
                    <button class="button button--small">Save preferences</button>
                </form>
            </div>
        </div>
    </aside>
</div>
@endsection
