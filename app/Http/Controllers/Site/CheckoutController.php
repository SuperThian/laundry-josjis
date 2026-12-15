<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Rules\TurnstileToken;
use App\Services\OrderService;
use App\Services\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function show(ScheduleService $schedule)
    {
        $q = CartSession::quote();
        if (! $q['items']) {
            return redirect()->route('cart.index')->with('warning', 'Keranjang masih kosong. Pilih layanan terlebih dahulu.');
        }
        $arrival = CartSession::arrival();
        $user = auth()->user();

        return view('checkout.show', $q + [
            'arrival' => $arrival,
            'availability' => CartSession::availability($q['items'], $arrival),
            'slots' => $arrival ? $schedule->slots($arrival->copy()->startOfDay()) : [],
            'maxDate' => now()->addDays(Setting::int('booking_max_days_ahead', 14))->toDateString(),
            'idempotencyKey' => (string) Str::uuid(),
            'prefill' => [
                'name' => old('name', $user?->customer?->name ?? $user?->name),
                'phone' => old('phone', $user?->customer?->phone ?? $user?->phone),
                'email' => old('email', $user?->email),
            ],
        ]);
    }

    public function store(Request $r, OrderService $orders)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'arrival_date' => ['required', 'date_format:Y-m-d'],
            'arrival_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_term' => ['nullable', 'in:now,on_pickup'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'cf-turnstile-response' => TurnstileToken::rules(),
        ], [
            'name.required' => 'Nama wajib diisi.',
            'phone.required' => 'Nomor HP/WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor HP tidak valid (8-20 digit, boleh diawali +).',
            'email.email' => 'Format email tidak valid.',
            'arrival_date.required' => 'Pilih tanggal kedatangan.', 'arrival_date.date_format' => 'Tanggal kedatangan tidak valid.',
            'arrival_time.required' => 'Pilih jam kedatangan.', 'arrival_time.date_format' => 'Jam kedatangan tidak valid.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
            'cf-turnstile-response.required' => 'Selesaikan verifikasi keamanan.',
        ]);

        $lines = CartSession::sanitize();
        if (! $lines) {
            return redirect()->route('cart.index')->with('warning', 'Keranjang masih kosong.');
        }
        $arrival = CartSession::parse($d['arrival_date'], $d['arrival_time']);
        $err = $arrival ? CartSession::dateError($arrival) : 'Jadwal kedatangan tidak valid.';
        if ($err) {
            throw ValidationException::withMessages(['arrival_date' => $err]);
        }

        $order = $orders->create([
            'name' => $d['name'], 'phone' => $d['phone'], 'email' => $d['email'] ?? null, 'notes' => $d['notes'] ?? null,
            'payment_term' => $d['payment_term'] ?? 'now', 'idempotency_key' => $d['idempotency_key'],
            'arrival_at' => $arrival, 'items' => $lines,
        ], 'website', null, auth()->user());

        CartSession::clear();

        return redirect()->route('booking.success', $order->tracking_token);
    }

    public function success(string $token)
    {
        $order = Order::with('items.addons')->where('tracking_token', $token)->firstOrFail();

        return view('booking.success', ['order' => $order, 'trackUrl' => route('tracking.show', $order->tracking_token)]);
    }
}
