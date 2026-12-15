@extends('layouts.auth')
@section('title', 'Lupa password')
@section('content')
<h1 class="page-title">Lupa password</h1>
<p class="mt-1 text-sm text-muted">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru.</p>
<form method="POST" action="{{ route('password.email') }}" class="mt-4 space-y-4">
    @csrf
    <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autofocus></x-form.field>
    <x-turnstile />
    <button class="btn-primary w-full">Kirim tautan reset</button>
</form>
<p class="mt-4 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-primary">Kembali ke halaman masuk</a></p>
@endsection
