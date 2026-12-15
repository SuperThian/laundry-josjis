<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /** Status order di mana pembayaran sudah boleh dicatat (setelah invoice final terbit). */
    public const PAYABLE = ['weighing', 'invoice_approved', 'in_production', 'quality_control', 'packing', 'ready_for_pickup'];

    private function fail(string $msg, string $field = 'amount'): never
    {
        throw ValidationException::withMessages([$field => $msg]);
    }

    private function assertPayable(Order $o): void
    {
        if (! in_array($o->status, self::PAYABLE, true) || ! $o->invoices()->where('status', '!=', 'void')->exists()) {
            $this->fail('Pembayaran hanya dapat dilakukan setelah invoice final diterbitkan.');
        }
        if ($o->balance <= 0) {
            $this->fail('Pesanan ini sudah lunas.');
        }
    }

    /** Catat pembayaran tunai / transfer manual oleh Admin. */
    public function recordManual(Order $o, string $method, int $amount, ?User $by, ?string $reference = null, ?int $tendered = null, ?string $note = null): Payment
    {
        if (! in_array($method, ['cash', 'transfer'], true)) {
            $this->fail('Metode pembayaran tidak valid.', 'method');
        }
        $payment = DB::transaction(function () use ($o, $method, $amount, $by, $reference, $tendered, $note) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            $this->assertPayable($o);
            if ($amount <= 0 || $amount > $o->balance) {
                $this->fail('Nominal harus antara Rp1 dan sisa tagihan Rp'.number_format($o->balance, 0, ',', '.').'.');
            }
            $shift = $by ? CashierShift::where('user_id', $by->id)->where('status', 'open')->first() : null;
            if ($method === 'cash') {
                if (! $shift) {
                    $this->fail('Buka shift kasir terlebih dahulu untuk menerima pembayaran tunai.', 'method');
                }
                if ($tendered !== null && $tendered < $amount) {
                    $this->fail('Uang diterima kurang dari nominal pembayaran.', 'tendered');
                }
            } elseif (! $reference) {
                $this->fail('Isi referensi/bukti transfer.', 'reference');
            }

            $p = $o->payments()->create([
                'invoice_id' => $o->invoices()->where('status', '!=', 'void')->value('id'),
                'method' => $method,
                'status' => 'paid',
                'amount' => $amount,
                'tendered' => $method === 'cash' ? ($tendered ?? $amount) : null,
                'reference' => $reference,
                'paid_at' => now(),
                'note' => $note,
                'cashier_shift_id' => $shift?->id,
                'received_by' => $by?->id,
            ]);
            if ($method === 'cash') {
                CashMovement::create([
                    'cashier_shift_id' => $shift->id, 'type' => 'sale', 'amount' => $amount,
                    'description' => 'Pembayaran '.$o->order_no, 'payment_id' => $p->id, 'user_id' => $by?->id,
                ]);
            }
            $this->syncOrder($o);
            ActivityLog::record('payment.recorded', $o, strtoupper($method).' Rp'.number_format($amount, 0, ',', '.').' untuk '.$o->order_no);

            return $p;
        });
        $o->refresh();
        if ($o->payment_status === 'paid') {
            Notifier::order($o, 'payment_received');
        }

        return $payment;
    }

    /** Hitung ulang paid_total, refunded_total dan payment_status order dari riwayat. */
    public function syncOrder(Order $o): Order
    {
        $paid = (int) $o->payments()->where('status', 'paid')->sum('amount');
        $refunded = (int) $o->refunds()->where('status', 'completed')->sum('amount');
        $last = $o->payments()->whereIn('status', ['pending', 'failed', 'expired'])->first();

        if ($paid > 0 && $refunded >= $paid) {
            $st = 'refunded';
        } elseif ($refunded > 0) {
            $st = 'partially_refunded';
        } elseif ($o->total > 0 && $paid >= $o->total) {
            $st = 'paid';
        } elseif ($o->payments()->where('status', 'pending')->exists()) {
            $st = 'pending';
        } elseif ($paid === 0 && $last) {
            $st = $last->status;
        } else {
            $st = 'unpaid';
        }
        $o->update(['paid_total' => $paid, 'refunded_total' => $refunded, 'payment_status' => $st]);

        return $o;
    }

    // ------------------------------------------------------------ Midtrans Snap (Sandbox)

    public function midtransConfigured(): bool
    {
        return (bool) config('services.midtrans.server_key') && (bool) config('services.midtrans.client_key');
    }

    private function serverKey(): string
    {
        $key = (string) config('services.midtrans.server_key');
        if ($key === '' || ! (bool) config('services.midtrans.client_key')) {
            $this->fail('Midtrans Sandbox belum dikonfigurasi (isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env).', 'payment');
        }
        if (! str_starts_with($key, 'SB-')) {
            $this->fail('Hanya Midtrans Sandbox yang diizinkan (server key harus berawalan SB-).', 'payment');
        }

        return $key;
    }

    /** Buat transaksi Snap dari backend untuk sisa tagihan. Mengembalikan payment pending berisi snap_token. */
    public function createSnap(Order $o): Payment
    {
        $key = $this->serverKey();

        return DB::transaction(function () use ($o, $key) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            $this->assertPayable($o);
            $balance = $o->balance;

            // Pakai ulang token pending yang nominalnya sama agar tidak membuat transaksi ganda.
            $existing = $o->payments()->where('method', 'midtrans')->where('status', 'pending')
                ->where('amount', $balance)->where('created_at', '>=', now()->subHours(23))->whereNotNull('snap_token')->first();
            if ($existing) {
                return $existing;
            }

            $mid = Str::upper($o->order_no.'-'.Str::random(6));
            $res = Http::withBasicAuth($key, '')->acceptJson()->asJson()->timeout(20)
                ->post('https://app.sandbox.midtrans.com/snap/v1/transactions', [
                    'transaction_details' => ['order_id' => $mid, 'gross_amount' => $balance],
                    'customer_details' => array_filter([
                        'first_name' => $o->customer_name, 'email' => $o->customer_email, 'phone' => $o->customer_phone,
                    ]),
                    'item_details' => [['id' => $o->order_no, 'price' => $balance, 'quantity' => 1, 'name' => 'Laundry '.$o->order_no]],
                    'callbacks' => ['finish' => route('tracking.show', $o->tracking_token)],
                ]);
            if (! $res->successful() || ! $res->json('token')) {
                $this->fail('Gagal membuat transaksi Midtrans: '.($res->json('error_messages.0') ?? 'layanan tidak merespons').'.', 'payment');
            }

            $payment = $o->payments()->create([
                'invoice_id' => $o->invoices()->where('status', '!=', 'void')->value('id'),
                'method' => 'midtrans', 'status' => 'pending', 'amount' => $balance,
                'midtrans_order_id' => $mid, 'snap_token' => $res->json('token'), 'is_sandbox' => true,
            ]);
            $this->syncOrder($o);

            return $payment;
        });
    }

    /**
     * Proses notifikasi/webhook Midtrans. Pelunasan HANYA ditetapkan dari sini (bukan callback frontend).
     *
     * @return array{0:int,1:string} [http status, pesan]
     */
    public function handleNotification(array $p): array
    {
        $key = (string) config('services.midtrans.server_key');
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $f) {
            if (! isset($p[$f])) {
                return [400, 'Payload tidak lengkap'];
            }
        }
        $expected = hash('sha512', $p['order_id'].$p['status_code'].$p['gross_amount'].$key);
        if ($key === '' || ! hash_equals($expected, (string) $p['signature_key'])) {
            return [403, 'Signature tidak valid'];
        }

        $notice = null;
        $code = DB::transaction(function () use ($p, &$notice) {
            $payment = Payment::where('midtrans_order_id', $p['order_id'])->lockForUpdate()->first();
            if (! $payment) {
                return [404, 'Transaksi tidak dikenal'];
            }
            if ((int) round((float) $p['gross_amount']) !== (int) $payment->amount) {
                ActivityLog::record('payment.amount_mismatch', $payment, 'Nominal notifikasi tidak cocok', ['payload' => $p]);

                return [400, 'Nominal tidak cocok'];
            }
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            $ts = $p['transaction_status'];
            $fraud = $p['fraud_status'] ?? 'accept';

            $new = match (true) {
                $ts === 'settlement', $ts === 'capture' && $fraud === 'accept' => 'paid',
                $ts === 'pending', $ts === 'capture' => 'pending',
                in_array($ts, ['deny', 'cancel', 'failure'], true) => 'failed',
                $ts === 'expire' => 'expired',
                default => null,
            };
            if ($new === null) {
                return [200, 'Diabaikan'];
            }
            if ($payment->status === 'paid') {
                return [200, 'Sudah diproses'];            // idempotent
            }
            if ($new === 'paid') {
                $balanceBefore = $order->balance;
                $dupNote = $balanceBefore <= 0 && ! in_array($order->status, ['cancelled', 'no_show'], true)
                    ? 'Pembayaran ganda (kelebihan bayar) — ajukan refund' : null;
                $payment->update([
                    'status' => 'paid', 'paid_at' => now(), 'payment_type' => $p['payment_type'] ?? null,
                    'raw_notification' => $p, 'note' => $dupNote ?? $payment->note,
                ]);
                if ($dupNote) {
                    ActivityLog::record('payment.duplicate', $payment, $dupNote);
                }
                $this->syncOrder($order);
                $notice = $order;
            } elseif ($payment->status === 'pending' || in_array($payment->status, ['failed', 'expired'], true)) {
                $payment->update(['status' => $new, 'payment_type' => $p['payment_type'] ?? $payment->payment_type, 'raw_notification' => $p]);
                $this->syncOrder($order);
            }

            return [200, 'OK'];
        });

        if ($notice && $notice->fresh()->payment_status === 'paid') {
            Notifier::order($notice->fresh(), 'payment_received');
        }

        return $code;
    }
}
