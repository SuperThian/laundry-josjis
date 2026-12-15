@extends('layouts.auth')
@section('title', 'Lupa password')
@section('content')
<div class="grid size-12 place-items-center rounded-2xl grad-blue text-primary"><i data-lucide="key-round" class="size-6"></i></div>
<h1 class="page-title mt-3">Lupa password</h1>
<p class="mt-1 text-sm text-muted">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru.</p>
<form method="POST" action="{{ route('password.email') }}" class="mt-4 space-y-4">
    @csrf
    <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input min-h-11 w-full min-h-11" value="{{ old('email') }}" required autofocus></x-form.field>
    <x-turnstile />
    <button class="btn-primary btn-lg w-full">Kirim tautan reset</button>
</form>
<p class="mt-4 text-center text-sm"><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-primary">Kembali ke halaman masuk</a></p>
@endsection
