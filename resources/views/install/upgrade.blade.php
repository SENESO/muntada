<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Upgrade Muntada</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
<div class="container" style="max-width:520px;">
    <div class="block" style="margin-top:60px;"><div class="block-body" style="padding:30px;text-align:center;">
        <h1 style="font-size:20px;">Upgrade available</h1>
        <p style="color:var(--text-secondary);">Your installation is on version {{ $from }}. Upgrade to {{ $to }} now?</p>
        <form method="POST" action="{{ route('install.upgrade') }}">
            @csrf
            <button class="button button--primary">Run upgrade</button>
        </form>
    </div></div>
</div>
</body>
</html>
