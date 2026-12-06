@php $ar = ($locale ?? 'en') === 'ar'; @endphp
<!DOCTYPE html>
<html lang="{{ $ar ? 'ar' : 'en' }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $ar ? 'التنصيب مقفول' : 'Installer locked' }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
<div class="container" style="max-width:560px;padding-top:60px;">
    <div class="block">
        <div class="block-header">{{ $ar ? 'التنصيب مقفول' : 'Installer locked' }}</div>
        <div class="block-body" style="font-size:14.5px;color:var(--text-secondary);line-height:1.6;">
            @if($ar)
                المنتدي منصَّب بالفعل على هذه النسخة، لذلك لا يمكن تشغيل التنصيب مرة أخرى.
                لإعادة التنصيب فوق البيانات الحالية احذف الملف <code>storage/installed.lock</code> أولاً.
            @else
                This board is already installed, so the installer cannot run again.
                To install over the current data, delete <code>storage/installed.lock</code> first.
            @endif
            @if(!empty($lock['installed_at']))
                <div style="margin-top:10px;font-size:13px;color:var(--text-tertiary);">
                    {{ $ar ? 'تاريخ التنصيب' : 'Installed' }}: {{ \Illuminate\Support\Carbon::parse($lock['installed_at'])->format('M j, Y · H:i') }}
                    · {{ $ar ? 'الإصدار' : 'Version' }} {{ $lock['version'] ?? '' }}
                </div>
            @endif
        </div>
        <div class="block-body" style="border-top:1px solid var(--separator);">
            <a href="{{ route('home') }}" class="button button--primary">{{ $ar ? 'افتح المنتدي' : 'Open the board' }}</a>
            <a href="{{ route('admin.index') }}" class="button">{{ $ar ? 'لوحة التحكم' : 'Admin panel' }}</a>
        </div>
    </div>
</div>
</body>
</html>
