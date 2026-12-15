@extends('layouts.public')
@section('title', 'FAQ & Kontak')
@section('content')
<div class="hero-bg relative"><div class="mx-auto max-w-7xl px-4 pb-16 pt-10 lg:px-8"><h1 class="text-3xl font-extrabold sm:text-4xl">FAQ & Kontak</h1><p class="mt-2 text-white/80">Temukan jawaban cepat atau hubungi kami langsung.</p></div></div>
<div class="mx-auto -mt-8 max-w-7xl px-4 pb-10 lg:px-8">
    <div class="relative grid gap-6 md:grid-cols-[1.2fr_1fr]">
        <div class="space-y-6">
            <section class="card-soft p-5 sm:p-6" x-data="{ open: 0 }">
                <h2 class="section-title">Pertanyaan yang sering diajukan</h2>
                @if ($faqs)
                    <div class="mt-3 divide-y divide-line">
                        @foreach ($faqs as $i => $f)
                            <div class="py-3">
                                <button type="button" class="flex min-h-11 w-full items-center justify-between gap-3 text-left text-sm font-semibold" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}">{{ $f['q'] ?? '' }}<i data-lucide="chevron-down" class="size-4 shrink-0 transition-transform" :class="open === {{ $i }} ? 'rotate-180' : ''"></i></button>
                                <div class="acc-panel" :data-open="open === {{ $i }}"><div><p class="pb-1 pt-2 text-sm text-muted">{{ $f['a'] ?? '' }}</p></div></div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-2 text-sm text-muted">Belum ada FAQ.</p>
                @endif
            </section>
            <section class="card-soft p-5 sm:p-6">
                <h2 class="section-title">Kirim pesan / komplain</h2>
                <x-ui.flash />
                <form method="POST" action="{{ route('complaints.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-form.field label="Nama" name="name" :required="true"><input id="name" name="name" class="input min-h-11" value="{{ old('name') }}" required></x-form.field>
                        <x-form.field label="No. HP" name="phone"><input id="phone" name="phone" type="tel" class="input min-h-11" value="{{ old('phone') }}"></x-form.field>
                        <x-form.field label="Email" name="email"><input id="email" name="email" type="email" class="input min-h-11" value="{{ old('email') }}"></x-form.field>
                        <x-form.field label="Nomor pesanan (opsional)" name="order_no"><input id="order_no" name="order_no" class="input min-h-11 uppercase" value="{{ old('order_no') }}"></x-form.field>
                    </div>
                    <x-form.field label="Subjek" name="subject" :required="true"><input id="subject" name="subject" class="input min-h-11" value="{{ old('subject') }}" required></x-form.field>
                    <x-form.field label="Pesan" name="message" :required="true"><textarea id="message" name="message" rows="4" class="input min-h-11" required>{{ old('message') }}</textarea></x-form.field>
                    <x-turnstile />
                    <button class="btn-primary btn-lg">Kirim</button>
                </form>
            </section>
        </div>
        <div class="space-y-6">
            <section class="card-soft p-5 sm:p-6">
                <h2 class="section-title">Jam operasional</h2>
                <dl class="mt-3 divide-y divide-line text-sm">@foreach ($hours as $h)<div class="flex justify-between py-2"><dt>{{ $h['label'] }}</dt><dd class="font-semibold {{ $h['closed'] ? 'text-red-600' : '' }}">{{ $h['text'] }}</dd></div>@endforeach</dl>
            </section>
            @if (setting('contact_address') || setting('contact_phone') || setting('contact_whatsapp') || setting('contact_email'))
                <section class="card-soft space-y-3 p-5 text-sm sm:p-6">
                    <h2 class="section-title">Hubungi kami</h2>
                    @if (setting('contact_address'))<p class="flex items-start gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl grad-blue text-primary"><i data-lucide="map-pin" class="size-5"></i></span><span class="pt-2">{{ setting('contact_address') }}</span></p>@endif
                    @if (setting('contact_phone'))<p class="flex items-start gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl grad-blue text-primary"><i data-lucide="phone" class="size-5"></i></span><span class="pt-2">{{ setting('contact_phone') }}</span></p>@endif
                    @if (setting('contact_whatsapp'))<p class="flex items-start gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl grad-blue text-primary"><i data-lucide="message-circle" class="size-5"></i></span><span class="pt-2">{{ setting('contact_whatsapp') }}</span></p>@endif
                    @if (setting('contact_email'))<p class="flex items-start gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl grad-blue text-primary"><i data-lucide="mail" class="size-5"></i></span><span class="pt-2">{{ setting('contact_email') }}</span></p>@endif
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
