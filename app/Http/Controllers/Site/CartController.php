<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ServiceVariant;
use App\Models\Setting;
use App\Services\PricingService;
use App\Services\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(ScheduleService $schedule)
    {
        $q = CartSession::quote();
        $arrival = CartSession::arrival();
        $availability = CartSession::availability($q['items'], $arrival);
        if ($q['warning']) {
            session()->flash('warning', $q['warning']);
        }
        $slots = $arrival ? $schedule->slots($arrival->copy()->startOfDay()) : [];

        return view('cart.index', $q + [
            'arrival' => $arrival, 'availability' => $availability, 'slots' => $slots,
            'maxDate' => now()->addDays(Setting::int('booking_max_days_ahead', 14))->toDateString(),
            'blocked' => collect($availability)->contains(fn ($a) => ! $a['available']),
        ]);
    }

    private function validateQty(Request $r, ServiceVariant $v): string
    {
        $isKg = $v->service->price_unit === 'kg';
        $r->validate([
            'qty' => $isKg ? ['required', 'numeric', 'min:0.5', 'max:1000'] : ['required', 'integer', 'min:1', 'max:500'],
        ], [
            'qty.required' => 'Isi perkiraan '.($isKg ? 'berat' : 'jumlah').'.',
            'qty.numeric' => 'Jumlah harus berupa angka.',
            'qty.integer' => 'Jumlah harus bilangan bulat.',
            'qty.min' => $isKg ? 'Perkiraan berat minimal 0,5 kg.' : 'Jumlah minimal 1 pcs.',
            'qty.max' => 'Jumlah terlalu besar.',
        ]);

        return PricingService::normQty($r->input('qty'));
    }

    public function add(Request $r, PricingService $pricing, ScheduleService $schedule)
    {
        $r->validate([
            'variant_id' => ['required', 'integer'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'arrival_date' => ['nullable', 'date_format:Y-m-d', 'required_with:arrival_time'],
            'arrival_time' => ['nullable', 'date_format:H:i', 'required_with:arrival_date'],
        ], ['variant_id.required' => 'Pilih paket kecepatan.', 'arrival_date.date_format' => 'Tanggal kedatangan tidak valid.', 'arrival_time.date_format' => 'Jam kedatangan tidak valid.',
            'arrival_date.required_with' => 'Pilih tanggal kedatangan.', 'arrival_time.required_with' => 'Pilih jam kedatangan.']);

        $variant = ServiceVariant::with('service', 'speed')->find((int) $r->input('variant_id'));
        if (! $variant || ! $variant->is_active || ! $variant->service->is_active || ! $variant->speed->is_active) {
            throw ValidationException::withMessages(['variant_id' => 'Paket tidak tersedia.']);
        }
        $qty = $this->validateQty($r, $variant);
        $addons = collect($r->input('addons', []))->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0)->all();
        $pricing->quote([['variant_id' => $variant->id, 'qty' => $qty, 'addons' => $addons]]);   // validasi kompatibilitas add-on

        $arrival = $r->filled('arrival_date') ? CartSession::parse($r->input('arrival_date'), $r->input('arrival_time')) : CartSession::arrival();
        if ($r->filled('arrival_date') && ! $arrival) {
            throw ValidationException::withMessages(['arrival_date' => 'Jadwal kedatangan tidak valid.']);
        }
        if ($arrival) {
            $err = CartSession::dateError($arrival);
            $res = $err ? ['available' => false, 'reason' => $err] : $schedule->check($variant, $arrival);
            if (! $res['available']) {
                throw ValidationException::withMessages(['variant_id' => $variant->speed->name.': '.$res['reason']]);
            }
            session(['booking_arrival' => ['date' => $arrival->format('Y-m-d'), 'time' => $arrival->format('H:i')]]);
        }

        CartSession::add($variant->id, $qty, $addons);

        return redirect()->route('cart.index')->with('success', $variant->service->name.' ('.$variant->speed->name.') ditambahkan ke keranjang.');
    }

    public function update(Request $r, int $variant)
    {
        $line = collect(CartSession::lines())->firstWhere('variant_id', $variant);
        abort_unless($line, 404);
        $v = ServiceVariant::with('service')->findOrFail($variant);
        $qty = $this->validateQty($r, $v);
        CartSession::put(array_map(fn ($l) => (int) $l['variant_id'] === $variant ? ['qty' => $qty] + $l : $l, CartSession::lines()));

        return redirect()->route('cart.index')->with('success', 'Keranjang diperbarui.');
    }

    public function remove(int $variant)
    {
        CartSession::put(array_filter(CartSession::lines(), fn ($l) => (int) $l['variant_id'] !== $variant));

        return redirect()->route('cart.index')->with('success', 'Layanan dihapus dari keranjang.');
    }

    public function arrival(Request $r)
    {
        $d = $r->validate([
            'arrival_date' => ['nullable', 'date_format:Y-m-d', 'required_with:arrival_time'],
            'arrival_time' => ['nullable', 'date_format:H:i', 'required_with:arrival_date'],
        ], ['arrival_date.date_format' => 'Tanggal kedatangan tidak valid.', 'arrival_time.date_format' => 'Jam kedatangan tidak valid.',
            'arrival_date.required_with' => 'Pilih tanggal kedatangan.', 'arrival_time.required_with' => 'Pilih jam kedatangan.']);
        if (empty($d['arrival_date'])) {
            session()->forget('booking_arrival');

            return back()->with('success', 'Jadwal kedatangan dihapus.');
        }
        $arrival = CartSession::parse($d['arrival_date'], $d['arrival_time']);
        $err = $arrival ? CartSession::dateError($arrival) : 'Jadwal kedatangan tidak valid.';
        if (! $err && ! app(ScheduleService::class)->isOpenAt($arrival)) {
            $err = 'Jam kedatangan di luar jam operasional.';
        }
        if ($err) {
            throw ValidationException::withMessages(['arrival_date' => $err]);
        }
        session(['booking_arrival' => ['date' => $d['arrival_date'], 'time' => $d['arrival_time']]]);

        return back()->with('success', 'Jadwal kedatangan disimpan.');
    }
}
