@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
<div class="grid size-12 place-items-center rounded-2xl grad-blue text-primary"><i data-lucide="log-in" class="size-6"></i></div>
<h1 class="page-title mt-3">Masuk</h1>
<form method="POST" action="{{ route('login.store') }}" class="mt-4 space-y-4">
    @csrf
    <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input min-h-11 w-full min-h-11" value="{{ old('email') }}" autocomplete="email" required autofocus></x-form.field>
    <x-form.field label="Password" name="password"><input id="password" name="password" type="password" class="input min-h-11 w-full min-h-11" autocomplete="current-password" required></x-form.field>
    @if ($needsCaptcha)<x-turnstile />@endif
    <div class="flex items-center justify-between text-sm"><label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1" class="rounded border-line">Ingat saya</label><a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center font-semibold text-primary">Lupa password?</a></div>
    <button class="btn-primary btn-lg w-full">Masuk</button>
</form>
<p class="mt-4 text-center text-sm text-muted">Belum punya akun? <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center font-semibold text-primary">Daftar</a></p>
@endsection
