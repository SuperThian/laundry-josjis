@props(['indicator', 'at' => null])
@php($m = ['normal' => ['green', 'Normal'], 'near' => ['amber', 'Mendekati deadline'], 'late' => ['red', 'Terlambat'], 'done' => ['gray', 'Selesai']][$indicator] ?? ['gray', '-'])
<span class="inline-flex flex-col gap-0.5">
    <x-ui.badge :tone="$m[0]">{{ $m[1] }}</x-ui.badge>
    @if ($at)<span class="text-[11px] text-muted">{{ wib($at, 'd M, H.i') }}</span>@endif
</span>
