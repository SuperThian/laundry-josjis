@props(['icon' => 'inbox', 'title' => 'Belum ada data', 'text' => null])
<div {{ $attributes->class(['flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <span class="mb-3 grid size-12 place-items-center rounded-2xl bg-primary-50 text-primary"><i data-lucide="{{ $icon }}" class="size-6"></i></span>
    <p class="font-semibold">{{ $title }}</p>
    @if ($text)<p class="mt-1 max-w-sm text-sm text-muted">{{ $text }}</p>@endif
    {{ $slot }}
</div>
