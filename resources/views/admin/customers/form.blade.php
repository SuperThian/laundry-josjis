@extends('layouts.admin')
@section('title', $customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan')
@section('content')
<x-ui.page-header :title="$customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan'"><a href="{{ route('admin.customers.index') }}" class="btn-outline btn-sm">Kembali</a></x-ui.page-header>
<form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}" class="card card-pad max-w-xl space-y-4">
    @csrf @if ($customer->exists) @method('PUT') @endif
    <x-form.field label="Nama" name="name" :required="true"><input class="input" id="name" name="name" value="{{ old('name', $customer->name) }}" maxlength="120" required></x-form.field>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.field label="No. HP" name="phone"><input class="input" id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="30"></x-form.field>
        <x-form.field label="Email" name="email"><input class="input" type="email" id="email" name="email" value="{{ old('email', $customer->email) }}"></x-form.field>
    </div>
    <x-form.field label="Catatan" name="notes"><textarea class="input" id="notes" name="notes" rows="3">{{ old('notes', $customer->notes) }}</textarea></x-form.field>
    <button class="btn-primary">Simpan</button>
</form>
@endsection
