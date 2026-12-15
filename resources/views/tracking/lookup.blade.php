@extends('layouts.public')
@section('title', 'Lacak pesanan')
@section('content')
<div class="mx-auto max-w-lg px-4 py-10">
    <h1 class="page-title">Lacak pesanan</h1>
    <p class="mt-1 text-sm text-muted">Masukkan nomor pesanan dan kode pengambilan yang tertera di halaman booking atau email Anda.</p>
    <x-ui.flash />
    <form method="POST" action="{{ route('tracking.find') }}" class="card card-pad mt-5 space-y-4" x-data="{ byLink: {{ old('token') ? 'true' : 'false' }} }">
        @csrf
        <div x-show="!byLink" class="space-y-4">
            <x-form.field label="Nomor pesanan" name="order_no"><input id="order_no" name="order_no" class="input uppercase" value="{{ old('order_no') }}" placeholder="LJ261216-AB12C" autocomplete="off"></x-form.field>
            <x-form.field label="Kode pengambilan" name="pickup_code"><input id="pickup_code" name="pickup_code" class="input uppercase" value="{{ old('pickup_code') }}" maxlength="10" autocomplete="off"></x-form.field>
        </div>
        <div x-cloak x-show="byLink">
            <x-form.field label="Tautan / token pelacakan" name="token"><input id="token" name="token" class="input" value="{{ old('token') }}" :disabled="!byLink"></x-form.field>
        </div>
        <button class="btn-primary w-full">Lacak</button>
        <button type="button" class="w-full text-center text-xs font-semibold text-primary" @click="byLink = !byLink" x-text="byLink ? 'Gunakan nomor pesanan & kode' : 'Punya tautan pelacakan?'"></button>
    </form>
</div>
@endsection
