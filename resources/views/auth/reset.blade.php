@extends('layouts.auth')
@section('title', 'Password baru')
@section('content')
<h1 class="page-title">Buat password baru</h1>
<form method="POST" action="{{ route('password.update') }}" class="mt-4 space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input" value="{{ old('email', $email) }}" required></x-form.field>
    <x-form.field label="Password baru" name="password" hint="Minimal 8 karakter."><input id="password" name="password" type="password" class="input" autocomplete="new-password" required></x-form.field>
    <x-form.field label="Ulangi password baru" name="password_confirmation"><input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password" required></x-form.field>
    <button class="btn-primary w-full">Simpan password</button>
</form>
@endsection
