@extends('layouts.admin')
@section('title', 'Options')
@section('admin')
<div class="pageHeader"><h1>Board options</h1></div>
<form method="POST" action="{{ route('admin.options.update') }}">
    @csrf
    @php
        $labels = \App\Support\OptionRepository::LABELS;
        $sections = [];
        foreach ($options as $key => $default) {
            $sections[$labels[$key][1] ?? 'Other'][$key] = $default;
        }
    @endphp
    @foreach($sections as $section => $fields)
        <div class="block">
            <div class="block-header">{{ $section }}</div>
            <div class="block-body">
                @foreach($fields as $key => $default)
                    <div class="formRow">
                        <label for="opt-{{ $key }}">{{ $labels[$key][0] ?? $key }}</label>
                        @if(is_bool($default))
                            <label style="font-weight:400;"><input type="checkbox" id="opt-{{ $key }}" name="{{ $key }}" value="1" @checked($current[$key])> Enabled</label>
                        @elseif(is_int($default))
                            <input type="number" id="opt-{{ $key }}" name="{{ $key }}" value="{{ $current[$key] }}" style="width:120px;">
                        @elseif($key === 'defaultTheme')
                            <select id="opt-{{ $key }}" name="{{ $key }}" style="width:140px;">
                                @foreach(['system', 'light', 'dark'] as $theme)
                                    <option value="{{ $theme }}" @selected($current[$key] === $theme)>{{ ucfirst($theme) }}</option>
                                @endforeach
                            </select>
                        @elseif($key === 'mailEncryption')
                            <select id="opt-{{ $key }}" name="{{ $key }}" style="width:140px;">
                                @foreach(['tls', 'ssl', ''] as $enc)
                                    <option value="{{ $enc }}" @selected((string) $current[$key] === (string) $enc)>{{ $enc === '' ? 'None' : strtoupper($enc) }}</option>
                                @endforeach
                            </select>
                        @elseif(str_contains($key, 'Password'))
                            <input type="password" id="opt-{{ $key }}" name="{{ $key }}" value="{{ $current[$key] }}" autocomplete="new-password">
                        @else
                            <input id="opt-{{ $key }}" name="{{ $key }}" value="{{ $current[$key] }}">
                        @endif
                    </div>
                @endforeach
                @if($section === 'Email')
                    <p style="margin:4px 0 0;font-size:13px;color:var(--textMuted)">Leave SMTP host empty to use the server's own mail settings. Email notifications only send when they are switched on above.</p>
                @endif
            </div>
        </div>
    @endforeach
    <div class="block"><div class="block-body"><button class="button button--primary">Save options</button></div></div>
</form>
@endsection
