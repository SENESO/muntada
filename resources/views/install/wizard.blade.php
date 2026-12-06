@php
    $order = ['requirements' => 1, 'database' => 2, 'administrator' => 3, 'finished' => 4];
    $current = $order[$step] ?? 1;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $t['title'] }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <style>
        body { background: var(--bg); }
        .installShell { max-width: 680px; margin: 0 auto; padding: 40px 20px 60px; }
        .installTop { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 6px; }
        .installTop h1 { font-size: 26px; font-weight: 700; letter-spacing: -0.02em; margin: 0; }
        .installLead { color: var(--text-secondary); font-size: 14.5px; margin: 0 0 22px; line-height: 1.5; }
        .steps { display: flex; align-items: center; gap: 6px; margin-bottom: 22px; flex-wrap: wrap; }
        .step { display: flex; align-items: center; gap: 7px; font-size: 13px; color: var(--text-tertiary); }
        .stepNum { width: 22px; height: 22px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
                   background: var(--fill); color: var(--text-secondary); font-size: 12px; font-weight: 600; }
        .step.is-current { color: var(--text); font-weight: 600; }
        .step.is-current .stepNum { background: var(--accent); color: #fff; }
        .step.is-done .stepNum { background: color-mix(in srgb, var(--accent) 18%, transparent); color: var(--accent); }
        .stepSep { width: 14px; height: 1px; background: var(--separator); }
        .checkRow { display: flex; justify-content: space-between; padding: 7px 0; font-size: 14px; border-bottom: 1px solid var(--separator); }
        .checkRow:last-child { border-bottom: none; }
        .checkOk { color: var(--success, #1a8f4a); display: inline-flex; align-items: center; gap: 5px; font-size: 13px; }
        .checkBad { color: var(--danger); display: inline-flex; align-items: center; gap: 5px; font-size: 13px; font-weight: 600; }
        .installActions { display: flex; gap: 8px; align-items: center; margin-top: 16px; }
        .installFoot { margin-top: 22px; font-size: 12.5px; color: var(--text-tertiary); line-height: 1.6; }
    </style>
</head>
<body>
<div class="installShell">
    <div class="installTop">
        <h1>{{ $t['title'] }}</h1>
        <a href="{{ route('install.language', $t['language_url']) }}" class="button button--small">{{ $t['language'] }}</a>
    </div>
    <p class="installLead">{{ $t['subtitle'] }}</p>

    <div class="steps">
        @foreach($t['steps'] as $i => $label)
            @if($i > 0)<span class="stepSep"></span>@endif
            <span class="step @if($current === $i + 1) is-current @elseif($current > $i + 1) is-done @endif">
                <span class="stepNum">{{ $i + 1 }}</span>{{ $label }}
            </span>
        @endforeach
    </div>

    @if($errors->any())
        <div class="flash flash--error" style="margin-bottom:14px;">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    @if($step === 'requirements')
        <div class="block">
            <div class="block-header">{{ $t['requirements_heading'] }}</div>
            <div class="block-body">
                @foreach($checks as $key => $ok)
                    <div class="checkRow">
                        <span>{{ $t['checks'][$key] ?? $key }}</span>
                        @if($ok)
                            <span class="checkOk"><x-icon name="check" /> {{ $t['ok'] }}</span>
                        @else
                            <span class="checkBad"><x-icon name="close" /> {{ $t['fail'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        <p class="installLead" style="margin-top:14px;">{{ $t['requirements_intro'] }}</p>
        @if(in_array(false, $checks, true))
            <div class="flash flash--error">{{ $t['requirements_blocked'] }}</div>
        @else
            <div class="installActions">
                <a href="{{ route('install.database') }}" class="button button--primary">{{ $t['continue'] }}</a>
            </div>
        @endif
    @endif

    @if($step === 'database')
        <div class="block">
            <div class="block-header">{{ $t['database_heading'] }}</div>
            <div class="block-body">
                <p style="color:var(--text-secondary);font-size:13.5px;margin:0 0 14px;">{{ $t['database_intro'] }}</p>
                <form method="POST" action="{{ route('install.database.store') }}">
                    @csrf
                    <div class="formRow"><label for="db_host">{{ $t['db_host'] }}</label>
                        <input id="db_host" name="db_host" value="{{ old('db_host', $db['db_host'] ?? '127.0.0.1') }}" required></div>
                    <div class="formRow"><label for="db_port">{{ $t['db_port'] }}</label>
                        <input id="db_port" name="db_port" type="number" value="{{ old('db_port', $db['db_port'] ?? '3306') }}" required></div>
                    <div class="formRow"><label for="db_database">{{ $t['db_database'] }}</label>
                        <input id="db_database" name="db_database" value="{{ old('db_database', $db['db_database'] ?? '') }}" required></div>
                    <div class="formRow"><label for="db_username">{{ $t['db_username'] }}</label>
                        <input id="db_username" name="db_username" value="{{ old('db_username', $db['db_username'] ?? '') }}" required></div>
                    <div class="formRow"><label for="db_password">{{ $t['db_password'] }}</label>
                        <input id="db_password" name="db_password" type="password" value="{{ old('db_password', $db['db_password'] ?? '') }}"></div>
                    <div class="installActions">
                        <a href="{{ route('install.show') }}" class="button">{{ $t['back'] }}</a>
                        <button class="button button--primary">{{ $t['continue'] }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($step === 'administrator')
        <div class="block">
            <div class="block-header">{{ $t['admin_heading'] }}</div>
            <div class="block-body">
                <p style="color:var(--text-secondary);font-size:13.5px;margin:0 0 14px;">{{ $t['admin_intro'] }}</p>
                <form method="POST" action="{{ route('install.admin.store') }}">
                    @csrf
                    <div class="formRow"><label for="board_title">{{ $t['board_title'] }}</label>
                        <input id="board_title" name="board_title" value="{{ old('board_title', 'Muntada') }}" required></div>
                    <div class="formRow"><label for="admin_username">{{ $t['admin_username'] }}</label>
                        <input id="admin_username" name="admin_username" value="{{ old('admin_username') }}" required></div>
                    <div class="formRow"><label for="admin_email">{{ $t['admin_email'] }}</label>
                        <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required></div>
                    <div class="formRow"><label for="admin_password">{{ $t['admin_password'] }}</label>
                        <input id="admin_password" name="admin_password" type="password" required minlength="10"></div>
                    <div class="formRow"><label for="admin_password_confirmation">{{ $t['admin_password_confirmation'] }}</label>
                        <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" required></div>
                    <div class="installActions">
                        <a href="{{ route('install.database') }}" class="button">{{ $t['back'] }}</a>
                        <button class="button button--primary">{{ $t['install'] }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($step === 'finished')
        <div class="block">
            <div class="block-header">{{ $t['finish_heading'] }}</div>
            <div class="block-body">
                <p style="font-size:14.5px;color:var(--text-secondary);margin:0 0 16px;">{{ $t['finish_intro'] }}</p>
                <div class="installActions">
                    <a href="{{ route('home') }}" class="button button--primary">{{ $t['open_board'] }}</a>
                    <a href="{{ route('admin.index') }}" class="button">{{ $t['open_admin'] }}</a>
                </div>
            </div>
        </div>
        <p class="installFoot">{{ $t['locked_note'] }}</p>
    @endif
</div>
</body>
</html>
