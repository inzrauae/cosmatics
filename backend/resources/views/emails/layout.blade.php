<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#fbf4ec;font-family:Arial,Helvetica,sans-serif;color:#2f3527">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#fbf4ec;padding:24px 0"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:10px;overflow:hidden">
  <tr><td style="background:#4b5b33;color:#fff;padding:20px 28px;font-size:22px;font-family:Georgia,serif">{{ $store['name'] }}</td></tr>
  <tr><td style="padding:28px;font-size:15px;line-height:1.6">@yield('body')</td></tr>
  <tr><td style="padding:16px 28px;background:#f4ece2;font-size:12px;color:#6b6f63">
    {{ $store['phone'] }} · {{ $store['email'] }} · {{ $store['domain'] }}
  </td></tr>
</table></td></tr></table>
</body></html>
