<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Laundry Josjis Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body x-data="{ side: false }" class="bg-surface">
@php($menu = \App\Support\AdminMenu::for(auth()->user()))
<div class="flex min-h-screen">
    <div x-cloak x-show="side" class="fixed inset-0 z-40 bg-navy/50 lg:hidden no-print" @click="side = false"></div>
    <aside class="no-print fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-navy text-white transition-transform lg:translate-x-0" :class="{ 'translate-x-0': side }">
        <div class="flex h-16 items-center justify-between px-5"><x-logo :dark="true" /><button class="lg:hidden" @click="side = false"><i data-lucide="x" class="size-5"></i></button></div>
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 pb-6 pt-2">
            @foreach ($menu as $section => $items)
                <div>
                    <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-widest text-white/40">{{ $section }}</p>
                    @foreach ($items as $i)
                        <a href="{{ $i['url'] }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition {{ $i['active'] ? 'bg-accent text-navy font-semibold' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="{{ $i['icon'] }}" class="size-4 shrink-0"></i>{{ $i['label'] }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
        <header class="no-print sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-line bg-white/90 px-4 backdrop-blur md:px-6">
            <button class="btn-ghost btn-sm lg:hidden" @click="side = true" aria-label="Menu"><i data-lucide="menu" class="size-5"></i></button>
            <p class="hidden text-sm text-muted lg:block">{{ now()->translatedFormat('l, d F Y') }} · <span x-data x-text="new Date().toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', timeZone:'Asia/Jakarta'}).replace(':','.')"></span> WIB</p>
            <div class="flex items-center gap-2">
                <a href="{{ url('/') }}" target="_blank" class="btn-ghost btn-sm"><i data-lucide="globe" class="size-4"></i><span class="hidden sm:inline">Lihat website</span></a>
                <div class="relative" x-data="{ o: false }" @click.outside="o = false">
                    <button class="flex items-center gap-2 rounded-xl border border-line px-2.5 py-1.5 text-sm" @click="o = !o">
                        <span class="grid size-7 place-items-center rounded-full bg-primary text-xs font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="hidden text-left leading-tight sm:block"><span class="block text-xs font-bold">{{ auth()->user()->name }}</span><span class="block text-[10px] text-muted">{{ auth()->user()->isSuperAdmin() ? 'Super Admin' : 'Admin' }}</span></span>
                        <i data-lucide="chevron-down" class="size-4 text-muted"></i>
                    </button>
                    <div x-cloak x-show="o" class="absolute right-0 mt-2 w-48 rounded-xl border border-line bg-white p-1 shadow-lg">
                        <a class="block rounded-lg px-3 py-2 text-sm hover:bg-primary-50" href="{{ url('/akun/profil') }}">Profil & password</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">Keluar</button></form>
                    </div>
                </div>
            </div>
        </header>
        <main class="flex-1 p-4 md:p-6">
            <div class="mb-4 no-print"><x-ui.flash /></div>
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
