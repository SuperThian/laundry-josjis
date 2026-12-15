<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Laundry Josjis')</title>
</head>
<body style="margin:0;padding:0;background:#F5F7FB;font-family:'Plus Jakarta Sans',Arial,Helvetica,sans-serif;color:#10214B;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7FB;padding:24px 12px;">
<tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
        <tr><td style="background:#10214B;border-radius:14px 14px 0 0;padding:18px 24px;">
            <span style="font-size:20px;font-weight:800;color:#ffffff;">Laundry <span style="color:#CBF45B;">Josjis</span></span>
        </td></tr>
        <tr><td style="background:#ffffff;padding:28px 24px;border:1px solid #E3E8F2;border-top:0;">
            @yield('body')
        </td></tr>
        <tr><td style="padding:18px 24px;text-align:center;font-size:12px;color:#64708A;">
            <p style="margin:0 0 4px;">{{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</p>
            @if (setting('contact_address'))<p style="margin:0 0 4px;">{{ setting('contact_address') }}</p>@endif
            @if (setting('contact_phone'))<p style="margin:0 0 4px;">Telp {{ setting('contact_phone') }}</p>@endif
            <p style="margin:0;">Email ini dikirim otomatis. Antar dan ambil cucian langsung di outlet kami.</p>
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
