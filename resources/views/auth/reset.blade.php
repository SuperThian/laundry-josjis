@extends('layouts.auth')
@section('title', 'Password baru')
@section('content')
<div class="grid size-12 place-items-center rounded-2xl grad-blue text-primary"><i data-lucide="lock" class="size-6"></i></div>
<h1 class="page-title mt-3">Buat password baru</h1>
<form method="POST" action="{{ route('password.update') }}" class="mt-4 space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input min-h-11 w-full min-h-11" value="{{ old('email', $email) }}" required></x-form.field>
    <x-form.field label="Password baru" name="password" hint="Minimal 8 karakter."><input id="password" name="password" type="password" class="input min-h-11 w-full min-h-11" autocomplete="new-password" required></x-form.field>
    <x-form.field label="Ulangi password baru" name="password_confirmation"><input id="password_confirmation" name="password_confirmation" type="password" class="input min-h-11 w-full min-h-11" autocomplete="new-password" required></x-form.field>
    <button class="btn-primary btn-lg w-full">Simpan password</button>
</form>
@endsection
