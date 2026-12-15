@extends('layouts.admin')
@section('title', 'Pengaturan Website')
@section('content')
<x-ui.page-header title="Pengaturan Website" subtitle="Identitas, kontak, dan FAQ yang tampil di website pelanggan." />
<form method="POST" action="{{ route('admin.website.update') }}" class="grid gap-4 lg:grid-cols-2" x-data="{ faqs: @js($faqs) }">
    @csrf @method('PUT')
    <section class="card card-pad space-y-4">
        <h2 class="section-title">Identitas & kontak</h2>
        <x-form.field label="Nama bisnis" name="business_name" required><input name="business_name" class="input" value="{{ old('business_name', setting('business_name', 'Laundry Josjis')) }}" required></x-form.field>
        <x-form.field label="Tagline" name="tagline" required><input name="tagline" class="input" value="{{ old('tagline', setting('tagline')) }}" required></x-form.field>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.field label="Telepon" name="contact_phone"><input name="contact_phone" class="input" value="{{ old('contact_phone', setting('contact_phone')) }}"></x-form.field>
            <x-form.field label="WhatsApp" name="contact_whatsapp" hint="Hanya ditampilkan sebagai kontak (tanpa integrasi API)."><input name="contact_whatsapp" class="input" value="{{ old('contact_whatsapp', setting('contact_whatsapp')) }}"></x-form.field>
        </div>
        <x-form.field label="Email kontak" name="contact_email"><input type="email" name="contact_email" class="input" value="{{ old('contact_email', setting('contact_email')) }}"></x-form.field>
        <x-form.field label="Alamat outlet" name="contact_address" hint="Kosongkan bila belum ingin ditampilkan."><textarea name="contact_address" rows="2" class="input">{{ old('contact_address', setting('contact_address')) }}</textarea></x-form.field>
    </section>
    <section class="card card-pad">
        <div class="mb-3 flex items-center justify-between"><h2 class="section-title">FAQ</h2><button type="button" class="btn-outline btn-sm" @click="faqs.push({q: '', a: ''})"><i data-lucide="plus" class="size-3.5"></i>Pertanyaan</button></div>
        <div class="space-y-3">
            <template x-for="(f, i) in faqs" :key="i">
                <div class="rounded-xl border border-line p-3">
                    <div class="flex items-center gap-2"><input :name="`faqs[${i}][q]`" x-model="f.q" class="input" placeholder="Pertanyaan">
                        <button type="button" class="btn-outline btn-sm text-red-600" @click="faqs.splice(i, 1)" aria-label="Hapus"><i data-lucide="trash-2" class="size-3.5"></i></button></div>
                    <textarea :name="`faqs[${i}][a]`" x-model="f.a" rows="2" class="input mt-2" placeholder="Jawaban"></textarea>
                </div>
            </template>
            <p x-show="!faqs.length" class="text-sm text-muted">Belum ada FAQ.</p>
        </div>
    </section>
    <div class="lg:col-span-2 flex justify-end"><button class="btn-primary"><i data-lucide="check" class="size-4"></i>Simpan pengaturan</button></div>
</form>
@endsection
