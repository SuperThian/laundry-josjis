@extends('layouts.auth')
@section('title', 'Daftar')
@section('content')
<h1 class="page-title">Buat akun</h1>
<p class="mt-1 text-sm text-muted">Akun memudahkan Anda melihat riwayat pesanan. Booking tanpa akun tetap bisa.</p>
<form method="POST" action="{{ route('register.store') }}" class="mt-4 space-y-4">
    @csrf
    <x-form.field label="Nama" name="name"><input id="name" name="name" class="input" value="{{ old('name') }}" autocomplete="name" required></x-form.field>
    <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input" value="{{ old('email') }}" autocomplete="email" required></x-form.field>
    <x-form.field label="No. HP / WhatsApp" name="phone"><input id="phone" name="phone" type="tel" class="input" value="{{ old('phone') }}" autocomplete="tel" required></x-form.field>
    <x-form.field label="Password" name="password" hint="Minimal 8 karakter."><input id="password" name="password" type="password" class="input" autocomplete="new-password" required></x-form.field>
    <x-form.field label="Ulangi password" name="password_confirmation"><input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password" required></x-form.field>
    <x-turnstile />
    <button class="btn-primary w-full">Daftar</button>
</form>
<p class="mt-4 text-center text-sm text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-primary">Masuk</a></p>
@endsection
