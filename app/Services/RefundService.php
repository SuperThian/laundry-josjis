<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundService
{
    public function __construct(private PaymentService $payments) {}

    private function fail(string $msg, string $field = 'amount'): never
    {
        throw ValidationException::withMessages([$field => $msg]);
    }

    /** Nominal maksimum yang masih dapat diajukan: pembayaran bersih dikurangi refund selesai & yang sedang berjalan. */
    public function refundable(Order $o): int
    {
        $paid = (int) $o->payments()->where('status', 'paid')->sum('amount');
        $used = (int) $o->refunds()->whereIn('status', ['requested', 'approved', 'completed'])->sum('amount');

        return max(0, $paid - $used);
    }

    public function request(Order $o, int $amount, string $reason, ?User $by): Refund
    {
        return DB::transaction(function () use ($o, $amount, $reason, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            $max = $this->refundable($o);
            if ($amount <= 0 || $amount > $max) {
                $this->fail($max > 0
                    ? 'Nominal refund maksimal Rp'.number_format($max, 0, ',', '.').'.'
                    : 'Tidak ada pembayaran yang dapat direfund pada pesanan ini.');
            }
            $r = $o->refunds()->create(['amount' => $amount, 'reason' => $reason, 'status' => 'requested', 'requested_by' => $by?->id]);
            ActivityLog::record('refund.requested', $r, 'Pengajuan refund Rp'.number_format($amount, 0, ',', '.').' '.$o->order_no);

            return $r;
        });
    }

    public function decide(Refund $r, bool $approve, ?string $note, User $by): Refund
    {
        return DB::transaction(function () use ($r, $approve, $note, $by) {
            $r = Refund::lockForUpdate()->findOrFail($r->id);
            if ($r->status !== 'requested') {
                $this->fail('Refund ini sudah diputuskan.', 'status');
            }
            $r->update(['status' => $approve ? 'approved' : 'rejected', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
            ActivityLog::record($approve ? 'refund.approved' : 'refund.rejected', $r, 'Refund '.$r->order->order_no.' '.($approve ? 'disetujui' : 'ditolak'));

            return $r;
        });
    }

    /** Selesaikan refund setelah dana benar-benar dikembalikan (atau simulasi sandbox berhasil). */
    public function complete(Refund $r, string $method, ?string $reference, User $by): Refund
    {
        if (! in_array($method, ['cash', 'transfer', 'midtrans_sandbox'], true)) {
            $this->fail('Metode refund tidak valid.', 'method');
        }
        $r = DB::transaction(function () use ($r, $method, $reference, $by) {
            $r = Refund::lockForUpdate()->findOrFail($r->id);
            if ($r->status !== 'approved') {
                $this->fail('Hanya refund yang disetujui dan belum selesai yang dapat diproses.', 'status');
            }
            $o = Order::lockForUpdate()->findOrFail($r->order_id);
            $paid = (int) $o->payments()->where('status', 'paid')->sum('amount');
            $done = (int) $o->refunds()->where('status', 'completed')->sum('amount');
            if ($r->amount > $paid - $done) {
                $this->fail('Nominal refund melebihi pembayaran bersih yang diterima.');
            }
            if ($method !== 'cash' && ! $reference) {
                $this->fail('Isi bukti/referensi pengembalian dana.', 'reference');
            }
            $shift = null;
            if ($method === 'cash') {
                $shift = CashierShift::where('user_id', $by->id)->where('status', 'open')->first();
                if (! $shift) {
                    $this->fail('Buka shift kasir terlebih dahulu untuk refund tunai.', 'method');
                }
                CashMovement::create([
                    'cashier_shift_id' => $shift->id, 'type' => 'refund', 'amount' => $r->amount,
                    'description' => 'Refund '.$o->order_no, 'refund_id' => $r->id, 'user_id' => $by->id,
                ]);
            }
            $r->update([
                'status' => 'completed', 'method' => $method, 'reference' => $reference,
                'completed_by' => $by->id, 'completed_at' => now(),
                'is_sandbox' => $method === 'midtrans_sandbox', 'cashier_shift_id' => $shift?->id,
            ]);
            $this->payments->syncOrder($o);
            ActivityLog::record('refund.completed', $r, 'Refund selesai Rp'.number_format($r->amount, 0, ',', '.').' '.$o->order_no, ['method' => $method]);

            return $r;
        });
        Notifier::order($r->order, 'refund_completed');

        return $r;
    }
}
