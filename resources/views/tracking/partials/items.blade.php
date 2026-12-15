{{-- Variabel: $order, $hasInvoice --}}
<div class="space-y-3">
    @foreach ($order->items as $it)
        <div class="rounded-xl border border-line p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ $it->service_name }}</p>
                    <p class="text-xs text-muted">{{ $it->speed_name }} - {{ $it->actual_qty !== null && $hasInvoice ? 'Ditagih '.qty_fmt($it->billed_qty) : 'Estimasi '.qty_fmt($it->estimated_qty) }} {{ $it->price_unit }}@if ($hasInvoice && $it->price_unit === 'kg' && $it->min_qty && bccomp((string) $it->actual_qty, (string) $it->min_qty, 2) < 0) (minimal {{ qty_fmt($it->min_qty) }} kg)@endif</p>
                </div>
                <div class="text-right">
                    <p class="font-semibold">{{ rupiah($it->line_total + $it->addons_total) }}</p>
                    @if ($it->deadline_at && $order->status !== 'cancelled')<x-ui.deadline :indicator="$it->deadlineIndicator()" :at="$it->deadline_at" />@endif
                </div>
            </div>
            @if ($it->addons->isNotEmpty())<p class="mt-1 text-xs text-muted">Add-on: {{ $it->addons->map(fn ($a) => $a->name.($a->unit === 'pcs' ? ' x'.(int) $a->qty : ''))->implode(', ') }}</p>@endif
            @if ($it->steps->isNotEmpty() && ! in_array($order->status, ['pending_confirmation', 'awaiting_arrival', 'cancelled', 'no_show'], true))
                <ol class="mt-3 flex flex-wrap gap-2">
                    @foreach ($it->steps as $st)
                        <li class="flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $st->status === 'done' ? 'bg-emerald-50 text-emerald-700' : ($st->status === 'in_progress' ? 'bg-primary-50 text-primary-700' : 'bg-slate-100 text-slate-500') }}">
                            <i data-lucide="{{ $st->status === 'done' ? 'check' : ($st->status === 'in_progress' ? 'loader' : 'circle') }}" class="size-3"></i>{{ $st->name }}
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endforeach
</div>
<dl class="mt-4 space-y-1 text-sm">
    @if ($hasInvoice)
        <div class="flex justify-between"><dt class="text-muted">Estimasi awal</dt><dd>{{ rupiah($order->estimated_total) }}</dd></div>
        <div class="flex justify-between text-base font-extrabold"><dt>Total final</dt><dd>{{ rupiah($order->total) }}</dd></div>
    @else
        <div class="flex justify-between text-base font-extrabold"><dt>Estimasi total</dt><dd>{{ rupiah($order->estimated_total) }}</dd></div>
        <p class="text-xs text-muted">Total final ditetapkan setelah cucian ditimbang di outlet.</p>
    @endif
</dl>
