<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $contactMessage->subject }}</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f7;font-family:-apple-system,BlinkMacSystemFont,'SF Pro Text','Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d1d1f;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f7;padding:32px 16px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:18px;padding:32px;">
        <tr><td style="font-size:13px;letter-spacing:.02em;color:#6e6e73;padding-bottom:20px;">{{ option('boardTitle') }} contact form</td></tr>
        <tr><td style="font-size:21px;font-weight:600;letter-spacing:-.01em;padding-bottom:16px;">{{ $contactMessage->subject }}</td></tr>
        <tr><td style="font-size:14px;line-height:1.6;color:#3a3a3c;padding-bottom:20px;">
          From {{ $contactMessage->name }} &lt;{{ $contactMessage->email }}&gt;<br>
          Sent {{ $contactMessage->created_at->format('j F Y, H:i') }}
          @if($contactMessage->user_id) · member #{{ $contactMessage->user_id }} @endif
        </td></tr>
        <tr><td style="font-size:15px;line-height:1.6;color:#1d1d1f;white-space:pre-line;border-top:1px solid #e8e8ed;padding-top:20px;">{{ $contactMessage->message }}</td></tr>
        <tr><td style="border-top:1px solid #e8e8ed;padding-top:16px;font-size:12px;line-height:1.6;color:#86868b;">
          Reply to this email to answer {{ $contactMessage->name }} directly. The message is also stored under Contact messages in the admin panel.
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
