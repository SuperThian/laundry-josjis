<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1746d1">
    <title>@yield('title', 'Laundry Josjis') — {{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</title>
    <meta name="description" content="@yield('description', 'Laundry Josjis: laundry kiloan dan premium garment care. Booking online, antar dan ambil langsung di outlet.')">
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="page-bg flex min-h-screen flex-col" x-data="{ nav: false, scrolled: false }" @scroll.window.passive="scrolled = window.scrollY > 8">
@php($cartCount = collect(session('cart', []))->count())
<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:font-semibold">Lewati ke konten</a>
<header class="pub-nav sticky top-0 z-40 text-white" :data-scrolled="scrolled">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 lg:px-8">
        <a href="{{ url('/') }}" aria-label="Laundry Josjis"><x-logo :dark="true" /></a>
        <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
            @foreach ([['Beranda', '/', 'home'], ['Layanan', '/layanan', 'catalog.*'], ['Lacak Pesanan', '/lacak', 'tracking.*'], ['FAQ & Kontak', '/kontak', 'pages.*']] as [$l, $u, $r])
                <a href="{{ url($u) }}" class="pub-nav-link" @if (request()->routeIs($r)) aria-current="page" @endif>{{ $l }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ url('/keranjang') }}" class="btn-glass relative min-h-10" aria-label="Keranjang{{ $cartCount ? ", {$cartCount} item" : '' }}">
                <i data-lucide="shopping-cart" class="size-4"></i><span class="hidden sm:inline">Keranjang</span>
                @if ($cartCount)<span class="cart-pop absolute -right-2 -top-2 grid size-5 place-items-center rounded-full bg-lime text-[10px] font-extrabold text-navy">{{ $cartCount }}</span>@endif
            </a>
            @auth
                <div class="relative" x-data="{ o: false }" @click.outside="o = false" @keydown.escape.window="o = false">
                    <button class="btn-glass min-h-10" @click="o = !o" :aria-expanded="o"><i data-lucide="user" class="size-4"></i><span class="hidden max-w-24 truncate sm:inline">{{ auth()->user()->name }}</span></button>
                    <div x-cloak x-show="o" x-transition.origin.top.right class="absolute right-0 mt-2 w-52 rounded-xl border border-line bg-white p-1 text-navy shadow-xl">
                        @if (auth()->user()->isStaff())<a class="block rounded-lg px-3 py-2 text-sm hover:bg-primary-50" href="{{ url('/admin') }}">Dashboard Admin</a>@endif
                        <a class="block rounded-lg px-3 py-2 text-sm hover:bg-primary-50" href="{{ url('/akun/pesanan') }}">Riwayat Pesanan</a>
                        <a class="block rounded-lg px-3 py-2 text-sm hover:bg-primary-50" href="{{ url('/akun/profil') }}">Profil</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">Keluar</button></form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn bg-white text-primary shadow-sm hover:bg-lime hover:text-navy min-h-10">Masuk</a>
            @endauth
            <button class="btn-glass min-h-10 px-3 md:hidden" @click="nav = !nav" :aria-expanded="nav" aria-label="Menu"><i data-lucide="menu" class="size-5"></i></button>
        </div>
    </div>
    <div x-cloak x-show="nav" x-transition class="border-t border-white/15 bg-[#10214b]/95 px-4 py-2 md:hidden">
        @foreach ([['Beranda', '/', 'home'], ['Layanan', '/layanan', 'catalog.*'], ['Lacak Pesanan', '/lacak', 'tracking.*'], ['FAQ & Kontak', '/kontak', 'pages.*']] as [$l, $u, $r])
            <a href="{{ url($u) }}" class="block rounded-lg px-3 py-3 text-sm font-semibold {{ request()->routeIs($r) ? 'bg-lime text-navy' : 'text-white hover:bg-white/10' }}">{{ $l }}</a>
        @endforeach
    </div>
</header>

<main id="konten" class="flex-1">
    @hasSection('flash')@else
        @if (session('error') || session('warning') || (isset($errors) && $errors->any()))<div class="mx-auto max-w-7xl px-4 pt-4 lg:px-8"><x-ui.flash :skip-success="true" /></div>@endif
    @endif
    @yield('content')
</main>

<footer class="pub-footer mt-16 text-white/80">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 md:grid-cols-3 lg:px-8">
        <div>
            <x-logo :dark="true" />
            <p class="mt-3 text-sm">{{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</p>
        </div>
        <div class="text-sm">
            <p class="mb-2 font-bold text-white">Jam operasional</p>
            <p class="flex items-center gap-2"><i data-lucide="clock" class="size-4 text-accent"></i>Setiap hari, 08.00–22.00 WIB</p>
            <p class="mt-1 flex items-center gap-2 text-white/70"><i data-lucide="store" class="size-4 text-accent"></i>Antar & ambil cucian langsung di outlet.</p>
        </div>
        <div class="text-sm">
            <p class="mb-2 font-bold text-white">Hubungi kami</p>
            @if (setting('contact_address'))<p>{{ setting('contact_address') }}</p>@endif
            @if (setting('contact_phone'))<p>Telp: {{ setting('contact_phone') }}</p>@endif
            @if (setting('contact_whatsapp'))<p>WhatsApp: {{ setting('contact_whatsapp') }}</p>@endif
            @if (setting('contact_email'))<p>{{ setting('contact_email') }}</p>@endif
            <a href="{{ url('/kontak') }}" class="btn-arrow mt-2 inline-flex items-center gap-2 font-semibold text-accent hover:underline"><i data-lucide="message-circle" class="size-4"></i>FAQ & kontak<i data-lucide="arrow-right" class="size-4"></i></a>
        </div>
    </div>
    <div class="border-t border-white/10 py-4 text-center text-xs text-white/50">© {{ date('Y') }} Laundry Josjis</div>
</footer>

{{-- Toast: pesan sukses dari server ditampilkan sebagai toast, error tetap inline --}}
<div class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4" aria-live="polite" x-data
     @if ($ok = session('success') ?? session('status')) x-init="$store.toast.show(@js($ok))" @endif>
    <template x-for="t in $store.toast.items" :key="t.id">
        <div class="toast pointer-events-auto flex max-w-sm items-center gap-2 rounded-xl bg-navy px-4 py-3 text-sm font-semibold text-white shadow-2xl">
            <i data-lucide="circle-check" class="size-4 shrink-0 text-lime"></i><span x-text="t.text"></span>
        </div>
    </template>
</div>
@stack('scripts')
</body>
</html>
