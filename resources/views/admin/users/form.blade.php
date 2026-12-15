@extends('layouts.admin')
@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('content')
@php($self = $user->exists && $user->is(auth()->user()))
<x-ui.page-header :title="$user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna'"><a href="{{ route('admin.users.index') }}" class="btn-outline"><i data-lucide="arrow-left" class="size-4"></i>Kembali</a></x-ui.page-header>
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card card-pad max-w-2xl space-y-4" autocomplete="off">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.field label="Nama" name="name" required><input id="name" name="name" class="input" value="{{ old('name', $user->name) }}" required></x-form.field>
        <x-form.field label="Email" name="email" required><input id="email" type="email" name="email" class="input" value="{{ old('email', $user->email) }}" required></x-form.field>
        <x-form.field label="No. HP" name="phone"><input id="phone" name="phone" class="input" value="{{ old('phone', $user->phone) }}"></x-form.field>
        <x-form.field label="Peran" name="role" required hint="{{ $self ? 'Anda tidak dapat mengubah peran sendiri.' : 'Admin dapat dibatasi lewat menu Role & Permission.' }}">
            <select id="role" name="role" class="input" @if ($self) style="pointer-events:none;background:#f8fafc" @endif>
                @foreach ($roleLabels as $k => $l)<option value="{{ $k }}" @selected(old('role', $currentRole) === $k)>{{ $l }}</option>@endforeach
            </select></x-form.field>
    </div>
    <x-form.field :label="$user->exists ? 'Password baru (kosongkan bila tidak diganti)' : 'Password'" name="password" :required="! $user->exists" hint="Minimal 8 karakter, kombinasi huruf dan angka.">
        <input id="password" type="password" name="password" class="input" autocomplete="new-password" @required(! $user->exists)></x-form.field>
    @if ($user->exists)
        <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="is_active" value="1" class="rounded border-line text-primary" @checked(old('is_active', $user->is_active)) @disabled($self)>Akun aktif @if ($self)<span class="text-xs font-normal text-muted">(tidak dapat dinonaktifkan sendiri)</span>@endif</label>
        @if ($self)<input type="hidden" name="is_active" value="1">@endif
    @endif
    <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('admin.users.index') }}" class="btn-outline">Batal</a></div>
</form>
@endsection
