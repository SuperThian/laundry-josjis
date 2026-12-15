<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Laundry Josjis</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-surface px-4 py-10">
    <div class="w-full max-w-md">
        <a href="{{ url('/') }}" class="mb-6 flex justify-center"><x-logo class="scale-110" /></a>
        <div class="card card-pad shadow-sm sm:p-7">
            <div class="mb-4"><x-ui.flash /></div>
            @yield('content')
        </div>
        <p class="mt-5 text-center text-xs text-muted">{{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</p>
    </div>
    @stack('scripts')
</body>
</html>
