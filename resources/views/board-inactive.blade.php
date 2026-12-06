<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ option('boardTitle') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    <div class="block" style="max-width:520px;margin:80px auto;">
        <div class="block-body" style="text-align:center;padding:40px;">
            <div style="font-size:44px;"><x-icon name="wrench" /></div>
            <p style="margin-top:12px;">{{ $message }}</p>
        </div>
    </div>
</body>
</html>
