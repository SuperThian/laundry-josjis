<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Order;
use App\Rules\TurnstileToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ComplaintController extends Controller
{
    private const MSG = [
        'name.required' => 'Nama wajib diisi.', 'subject.required' => 'Subjek wajib diisi.', 'message.required' => 'Pesan wajib diisi.',
        'message.min' => 'Pesan minimal 10 karakter.', 'email.email' => 'Format email tidak valid.', 'phone.regex' => 'Nomor HP tidak valid.',
        'cf-turnstile-response.required' => 'Selesaikan verifikasi keamanan.',
    ];

    private function create(array $d, ?Order $order): Complaint
    {
        do {
            $no = 'KMP-'.now()->format('ymd').'-'.strtoupper(Str::random(4));
        } while (Complaint::where('ticket_no', $no)->exists());

        return Complaint::create([
            'ticket_no' => $no, 'type' => $d['type'] ?? 'complaint', 'order_id' => $order?->id, 'customer_id' => $order?->customer_id,
            'name' => $d['name'], 'phone' => $d['phone'] ?? null, 'email' => $d['email'] ?? null,
            'subject' => $d['subject'], 'message' => $d['message'], 'status' => 'open',
        ]);
    }

    /** Formulir umum di halaman kontak. Nomor pesanan opsional. */
    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'order_no' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'cf-turnstile-response' => TurnstileToken::rules(),
        ], self::MSG);
        $order = filled($d['order_no'] ?? null) ? Order::where('order_no', strtoupper(trim($d['order_no'])))->first() : null;
        $c = $this->create($d, $order);

        return redirect()->route('pages.contact')->with('success', 'Pesan Anda terkirim. Nomor tiket: '.$c->ticket_no.'. Kami akan menghubungi Anda.');
    }

    /** Komplain / permintaan pembatalan dari halaman pelacakan (pemilik tautan rahasia). */
    public function storeForOrder(Request $r, string $token)
    {
        $order = Order::where('tracking_token', $token)->firstOrFail();
        $d = $r->validate([
            'type' => ['required', 'in:complaint,cancellation_request'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'cf-turnstile-response' => TurnstileToken::rules(),
        ], self::MSG);
        $c = $this->create($d + ['name' => $order->customer_name, 'phone' => $order->customer_phone, 'email' => $order->customer_email], $order);

        return redirect()->route('tracking.show', $token)->with('success', 'Laporan terkirim (tiket '.$c->ticket_no.'). Tim kami akan menindaklanjuti.');
    }
}
