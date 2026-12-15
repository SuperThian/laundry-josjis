@extends('layouts.public')
@section('title', 'FAQ & Kontak')
@section('content')
<div class="mx-auto max-w-5xl px-4 py-8">
    <h1 class="page-title">FAQ & Kontak</h1>
    <div class="mt-5 grid gap-6 md:grid-cols-[1.2fr_1fr]">
        <div class="space-y-6">
            <section class="card card-pad" x-data="{ open: 0 }">
                <h2 class="section-title">Pertanyaan yang sering diajukan</h2>
                @if ($faqs)
                    <div class="mt-3 divide-y divide-line">
                        @foreach ($faqs as $i => $f)
                            <div class="py-3">
                                <button type="button" class="flex w-full items-center justify-between gap-3 text-left text-sm font-semibold" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}">{{ $f['q'] ?? '' }}<i data-lucide="chevron-down" class="size-4 shrink-0"></i></button>
                                <p x-cloak x-show="open === {{ $i }}" class="mt-2 text-sm text-muted">{{ $f['a'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-2 text-sm text-muted">Belum ada FAQ.</p>
                @endif
            </section>
            <section class="card card-pad">
                <h2 class="section-title">Kirim pesan / komplain</h2>
                <x-ui.flash />
                <form method="POST" action="{{ route('complaints.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-form.field label="Nama" name="name" :required="true"><input id="name" name="name" class="input" value="{{ old('name') }}" required></x-form.field>
                        <x-form.field label="No. HP" name="phone"><input id="phone" name="phone" type="tel" class="input" value="{{ old('phone') }}"></x-form.field>
                        <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input" value="{{ old('email') }}"></x-form.field>
                        <x-form.field label="Nomor pesanan (opsional)" name="order_no"><input id="order_no" name="order_no" class="input uppercase" value="{{ old('order_no') }}"></x-form.field>
                    </div>
                    <x-form.field label="Subjek" name="subject" :required="true"><input id="subject" name="subject" class="input" value="{{ old('subject') }}" required></x-form.field>
                    <x-form.field label="Pesan" name="message" :required="true"><textarea id="message" name="message" rows="4" class="input" required>{{ old('message') }}</textarea></x-form.field>
                    <x-turnstile />
                    <button class="btn-primary">Kirim</button>
                </form>
            </section>
        </div>
        <div class="space-y-6">
            <section class="card card-pad">
                <h2 class="section-title">Jam operasional</h2>
                <dl class="mt-3 divide-y divide-line text-sm">@foreach ($hours as $h)<div class="flex justify-between py-2"><dt>{{ $h['label'] }}</dt><dd class="font-semibold {{ $h['closed'] ? 'text-red-600' : '' }}">{{ $h['text'] }}</dd></div>@endforeach</dl>
            </section>
            @if (setting('contact_address') || setting('contact_phone') || setting('contact_whatsapp') || setting('contact_email'))
                <section class="card card-pad space-y-2 text-sm">
                    <h2 class="section-title">Hubungi kami</h2>
                    @if (setting('contact_address'))<p class="flex gap-2"><i data-lucide="map-pin" class="mt-0.5 size-4 shrink-0 text-primary"></i>{{ setting('contact_address') }}</p>@endif
                    @if (setting('contact_phone'))<p class="flex gap-2"><i data-lucide="phone" class="mt-0.5 size-4 shrink-0 text-primary"></i>{{ setting('contact_phone') }}</p>@endif
                    @if (setting('contact_whatsapp'))<p class="flex gap-2"><i data-lucide="message-circle" class="mt-0.5 size-4 shrink-0 text-primary"></i>{{ setting('contact_whatsapp') }}</p>@endif
                    @if (setting('contact_email'))<p class="flex gap-2"><i data-lucide="mail" class="mt-0.5 size-4 shrink-0 text-primary"></i>{{ setting('contact_email') }}</p>@endif
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
