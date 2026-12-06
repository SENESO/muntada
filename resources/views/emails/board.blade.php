<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f7;font-family:-apple-system,BlinkMacSystemFont,'SF Pro Text','Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d1d1f;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f7;padding:32px 16px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:18px;padding:32px;">
        <tr><td style="font-size:13px;letter-spacing:.02em;color:#6e6e73;padding-bottom:20px;">{{ $boardTitle ?? option('boardTitle') }}</td></tr>
        <tr><td style="font-size:21px;font-weight:600;letter-spacing:-.01em;padding-bottom:12px;">{{ $headline }}</td></tr>
        <tr><td style="font-size:15px;line-height:1.6;color:#3a3a3c;padding-bottom:24px;">{{ $intro }}</td></tr>
        <tr><td style="padding-bottom:28px;">
          <a href="{{ $actionUrl }}" style="display:inline-block;background:#0a84ff;color:#ffffff;text-decoration:none;font-size:15px;font-weight:500;padding:12px 22px;border-radius:980px;">{{ $actionLabel }}</a>
        </td></tr>
        <tr><td style="border-top:1px solid #e8e8ed;padding-top:16px;font-size:12px;line-height:1.6;color:#86868b;">
          You receive this email because of your notification settings on {{ $boardTitle ?? option('boardTitle') }}.
          @if($unsubscribeUrl ?? null)
            <a href="{{ $unsubscribeUrl }}" style="color:#86868b;">Turn off email notifications</a>
          @else
            You can change them in your account preferences.
          @endif
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
