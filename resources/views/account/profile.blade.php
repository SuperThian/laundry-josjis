@extends('layouts.public')
@section('title', 'Profil')
@section('content')
<div class="mx-auto max-w-3xl px-4 lg:px-8 py-8">
    <h1 class="page-title mb-4">Akun saya</h1>
    @include('account._nav')
    <div class="grid gap-5 md:grid-cols-2">
        <form method="POST" action="{{ route('account.profile') }}" class="card-soft p-5 sm:p-6 space-y-4">
            @csrf @method('PUT')
            <h2 class="section-title">Profil</h2>
            <x-form.field label="Nama" name="name"><input id="name" name="name" class="input" value="{{ old('name', $user->name) }}" required></x-form.field>
            <x-form.field label="No. HP" name="phone"><input id="phone" name="phone" class="input" value="{{ old('phone', $user->phone) }}" required></x-form.field>
            <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input" value="{{ old('email', $user->email) }}" required></x-form.field>
            <x-form.field label="Password saat ini" name="current_password" hint="Wajib diisi hanya bila mengganti email."><input id="current_password" name="current_password" type="password" class="input" autocomplete="current-password"></x-form.field>
            <button class="btn-primary">Simpan profil</button>
        </form>
        <form method="POST" action="{{ route('account.password') }}" class="card-soft p-5 sm:p-6 space-y-4">
            @csrf @method('PUT')
            <h2 class="section-title">Ganti password</h2>
            <x-form.field label="Password saat ini" name="current_password"><input id="pw_current" name="current_password" type="password" class="input" required></x-form.field>
            <x-form.field label="Password baru" name="password" hint="Minimal 8 karakter."><input id="pw_new" name="password" type="password" class="input" required></x-form.field>
            <x-form.field label="Ulangi password baru" name="password_confirmation"><input id="pw_conf" name="password_confirmation" type="password" class="input" required></x-form.field>
            <button class="btn-primary">Ubah password</button>
        </form>
    </div>
</div>
@endsection
