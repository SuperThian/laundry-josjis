<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Laundry Josjis') — {{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</title>
    <meta name="description" content="@yield('description', 'Laundry Josjis: laundry kiloan dan premium garment care. Booking online, antar dan ambil langsung di outlet.')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col" x-data="{ nav: false }">
@php($cartCount = collect(session('cart', []))->count())
<header class="sticky top-0 z-40 border-b border-line bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
        <a href="{{ url('/') }}" aria-label="Laundry Josjis"><x-logo /></a>
        <nav class="hidden items-center gap-1 md:flex">
            @foreach ([['Beranda', '/', 'home'], ['Layanan', '/layanan', 'catalog.*'], ['Lacak Pesanan', '/lacak', 'tracking.*'], ['FAQ & Kontak', '/kontak', 'pages.*']] as [$l, $u, $r])
                <a href="{{ url($u) }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ request()->routeIs($r) ? 'bg-primary-50 text-primary' : 'text-navy-700 hover:text-primary' }}">{{ $l }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ url('/keranjang') }}" class="btn-outline btn-sm relative" aria-label="Keranjang">
                <i data-lucide="shopping-cart" class="size-4"></i><span class="hidden sm:inline">Keranjang</span>
                @if ($cartCount)<span class="absolute -right-1.5 -top-1.5 grid size-5 place-items-center rounded-full bg-primary text-[10px] font-bold text-white">{{ $cartCount }}</span>@endif
            </a>
            @auth
                <div class="relative" x-data="{ o: false }" @click.outside="o = false">
                    <button class="btn-ghost btn-sm" @click="o = !o"><i data-lucide="user" class="size-4"></i><span class="hidden max-w-24 truncate sm:inline">{{ auth()->user()->name }}</span></button>
                    <div x-cloak x-show="o" class="absolute right-0 mt-2 w-52 rounded-xl border border-line bg-white p-1 shadow-lg">
                        @if (auth()->user()->isStaff())<a class="block rounded-lg px-3 py-2 text-sm hover:bg-primary-50" href="{{ url('/admin') }}">Dashboard Admin</a>@endif
                        <a class="block rounded-lg px-3 py-2 text-sm hover:bg-primary-50" href="{{ url('/akun/pesanan') }}">Riwayat Pesanan</a>
                        <a class="block rounded-lg px-3 py-2 text-sm hover:bg-primary-50" href="{{ url('/akun/profil') }}">Profil</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">Keluar</button></form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn-primary btn-sm">Masuk</a>
            @endauth
            <button class="btn-ghost btn-sm md:hidden" @click="nav = !nav" aria-label="Menu"><i data-lucide="menu" class="size-5"></i></button>
        </div>
    </div>
    <div x-cloak x-show="nav" class="border-t border-line bg-white px-4 py-2 md:hidden">
        @foreach ([['Beranda', '/'], ['Layanan', '/layanan'], ['Lacak Pesanan', '/lacak'], ['FAQ & Kontak', '/kontak']] as [$l, $u])
            <a href="{{ url($u) }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold hover:bg-primary-50">{{ $l }}</a>
        @endforeach
    </div>
</header>

<main class="flex-1">
    @hasSection('flash')@else
        <div class="mx-auto max-w-6xl px-4 pt-4"><x-ui.flash /></div>
    @endif
    @yield('content')
</main>

<footer class="mt-16 bg-navy text-white/80">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 md:grid-cols-3">
        <div>
            <x-logo :dark="true" />
            <p class="mt-3 text-sm">{{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</p>
        </div>
        <div class="text-sm">
            <p class="mb-2 font-bold text-white">Jam operasional</p>
            <p>Setiap hari, 08.00–22.00 WIB</p>
            <p class="mt-1 text-white/60">Antar & ambil cucian langsung di outlet.</p>
        </div>
        <div class="text-sm">
            <p class="mb-2 font-bold text-white">Hubungi kami</p>
            @if (setting('contact_address'))<p>{{ setting('contact_address') }}</p>@endif
            @if (setting('contact_phone'))<p>Telp: {{ setting('contact_phone') }}</p>@endif
            @if (setting('contact_whatsapp'))<p>WhatsApp: {{ setting('contact_whatsapp') }}</p>@endif
            @if (setting('contact_email'))<p>{{ setting('contact_email') }}</p>@endif
            <a href="{{ url('/kontak') }}" class="mt-2 inline-block font-semibold text-accent hover:underline">FAQ & kontak →</a>
        </div>
    </div>
    <div class="border-t border-white/10 py-4 text-center text-xs text-white/50">© {{ date('Y') }} Laundry Josjis</div>
</footer>
@stack('scripts')
</body>
</html>
