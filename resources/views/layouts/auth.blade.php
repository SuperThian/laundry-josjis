<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Laundry Josjis</title>
    <script>document.documentElement.classList.add("js")</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center page-bg relative px-4 py-10">
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true"><span class="bubble -left-10 top-10 size-40 opacity-60"></span><span class="bubble -right-8 bottom-16 size-28 opacity-50" style="animation-delay:-3s"></span></div>
    <div class="relative w-full max-w-md">
        <a href="{{ url('/') }}" class="mb-6 flex justify-center"><x-logo class="scale-110" /></a>
        <div class="card-soft p-5 sm:p-7">
            <div class="mb-4"><x-ui.flash /></div>
            @yield('content')
        </div>
        <p class="mt-5 text-center text-xs text-muted">{{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</p>
    </div>
    @stack('scripts')
</body>
</html>
