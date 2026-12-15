{{-- Pemilih jadwal kedatangan. Variabel: $arrival (Carbon|null), $slots, $maxDate --}}
<div x-data="arrivalPicker(@js(['date' => $arrival?->format('Y-m-d') ?? old('arrival_date'), 'time' => $arrival?->format('H:i') ?? old('arrival_time'), 'slots' => $slots ?? [], 'url' => route('availability.slots')]))">
    <div class="grid gap-3 sm:grid-cols-2">
        <x-form.field label="Tanggal kedatangan" name="arrival_date" :required="true">
            <input type="date" id="arrival_date" name="arrival_date" class="input" x-model="date" min="{{ now()->toDateString() }}" max="{{ $maxDate }}" @change="load()">
        </x-form.field>
        <x-form.field label="Jam kedatangan" name="arrival_time" :required="true">
            <select id="arrival_time" name="arrival_time" class="input" x-model="time" :disabled="!slots.length">
                <option value="">Pilih jam</option>
                <template x-for="t in slots" :key="t"><option :value="t" :selected="t === time" x-text="t.replace(':', '.') + ' WIB'"></option></template>
            </select>
        </x-form.field>
    </div>
    <p class="mt-2 text-sm text-amber-700" x-show="msg" x-text="msg" x-cloak></p>
    <p class="mt-2 text-sm text-muted" x-show="loading" x-cloak>Memuat jam...</p>
</div>
