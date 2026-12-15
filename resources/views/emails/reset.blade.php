@extends('emails.layout')
@section('title', 'Reset password')
@section('body')
<p style="margin:0 0 6px;font-size:13px;color:#64708A;">Halo {{ $name }},</p>
<p style="margin:0 0 18px;font-size:15px;line-height:1.6;">Kami menerima permintaan untuk mengatur ulang password akun Laundry Josjis Anda. Klik tombol di bawah untuk membuat password baru. Tautan berlaku {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60) }} menit.</p>
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;"><tr><td style="background:#1746D1;border-radius:10px;">
    <a href="{{ $url }}" style="display:inline-block;padding:12px 22px;color:#ffffff;font-weight:700;font-size:14px;text-decoration:none;">Buat password baru</a>
</td></tr></table>
<p style="margin:0 0 8px;font-size:12px;color:#64708A;">Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah.</p>
<p style="margin:0;font-size:12px;color:#64708A;word-break:break-all;">Tautan: {{ $url }}</p>
@endsection
