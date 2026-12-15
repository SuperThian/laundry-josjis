@props(["skipSuccess" => false])
@php($msgs = collect([['green', 'circle-check', $skipSuccess ? null : (session('success') ?? session('status'))], ['red', 'circle-alert', session('error')], ['amber', 'triangle-alert', session('warning')]])->filter(fn ($m) => $m[2]))
@php($errs = isset($errors) ? $errors : new \Illuminate\Support\ViewErrorBag)
@if ($msgs->isNotEmpty() || $errs->any())
    <div class="space-y-2" x-data="{ open: true }" x-show="open">
        @foreach ($msgs as [$tone, $icon, $text])
            <div class="flex items-start gap-2 rounded-xl border px-4 py-3 text-sm
                {{ ['green' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'red' => 'border-red-200 bg-red-50 text-red-800', 'amber' => 'border-amber-200 bg-amber-50 text-amber-800'][$tone] }}">
                <i data-lucide="{{ $icon }}" class="mt-0.5 size-4 shrink-0"></i><span>{{ $text }}</span>
            </div>
        @endforeach
        @if ($errs->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <div class="mb-1 flex items-center gap-2 font-semibold"><i data-lucide="circle-alert" class="size-4"></i>Periksa kembali isian Anda</div>
                <ul class="list-disc space-y-0.5 pl-6">@foreach ($errs->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
    </div>
@endif
