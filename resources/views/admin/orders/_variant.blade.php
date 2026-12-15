{{-- Ubah paket: hanya paket dari layanan yang sama dan yang tersedia saat ini. --}}
@foreach ($order->items as $it)
    @php($opts = collect($options[$it->id] ?? [])->filter(fn ($o) => $o['variant']->id !== $it->service_variant_id))
    <form method="POST" action="{{ route($route, [$order, $it]) }}" class="flex flex-wrap items-end gap-2 rounded-xl border border-line p-3">
        @csrf
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold">{{ $it->service_name }} <span class="font-normal text-muted">saat ini {{ $it->speed_name }}</span></p>
            <select name="variant_id" class="input mt-1.5" required>
                <option value="">Pilih paket pengganti</option>
                @foreach ($opts as $o)
                    <option value="{{ $o['variant']->id }}" @disabled(! $o['check']['available'])>{{ $o['variant']->speed->name }} · {{ rupiah($o['variant']->price) }}/{{ $it->unit_label }}@if (! $o['check']['available']) — {{ $o['check']['reason'] }}@endif</option>
                @endforeach
            </select>
        </div>
        <button class="btn-primary btn-sm" @disabled($opts->isEmpty())>Ubah paket</button>
    </form>
@endforeach
