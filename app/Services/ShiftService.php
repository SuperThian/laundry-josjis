<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftService
{
    public function current(User $u): ?CashierShift
    {
        return CashierShift::where('user_id', $u->id)->where('status', 'open')->first();
    }

    public function open(User $u, int $openingCash, ?int $shiftNo = null): CashierShift
    {
        if ($this->current($u)) {
            throw ValidationException::withMessages(['shift' => 'Anda masih memiliki shift yang terbuka.']);
        }
        $shift = CashierShift::create([
            'user_id' => $u->id,
            'shift_no' => $shiftNo ?? (now()->hour < 15 ? 1 : 2),
            'opened_at' => now(),
            'opening_cash' => $openingCash,
            'status' => 'open',
        ]);
        ActivityLog::record('shift.opened', $shift, 'Shift dibuka, saldo awal Rp'.number_format($openingCash, 0, ',', '.'));

        return $shift;
    }

    public function movement(CashierShift $s, string $type, int $amount, string $desc, User $by): CashMovement
    {
        if (! $s->isOpen()) {
            throw ValidationException::withMessages(['shift' => 'Shift sudah ditutup.']);
        }
        if (! in_array($type, ['in', 'out'], true) || $amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal tidak valid.']);
        }
        if ($type === 'out' && $amount > $s->computeExpectedCash()) {
            throw ValidationException::withMessages(['amount' => 'Kas keluar melebihi saldo kas saat ini.']);
        }
        $m = CashMovement::create(['cashier_shift_id' => $s->id, 'type' => $type, 'amount' => $amount, 'description' => $desc, 'user_id' => $by->id]);
        ActivityLog::record('shift.movement', $m, ($type === 'in' ? 'Kas masuk' : 'Kas keluar').' Rp'.number_format($amount, 0, ',', '.').': '.$desc);

        return $m;
    }

    public function close(CashierShift $s, int $countedCash, ?string $note = null): CashierShift
    {
        return DB::transaction(function () use ($s, $countedCash, $note) {
            $s = CashierShift::lockForUpdate()->findOrFail($s->id);
            if (! $s->isOpen()) {
                throw ValidationException::withMessages(['shift' => 'Shift sudah ditutup.']);
            }
            $expected = $s->computeExpectedCash();
            $s->update([
                'closed_at' => now(), 'status' => 'closed', 'expected_cash' => $expected,
                'closing_cash' => $countedCash, 'difference' => $countedCash - $expected, 'note' => $note,
            ]);
            ActivityLog::record('shift.closed', $s, 'Shift ditutup, selisih Rp'.number_format($s->difference, 0, ',', '.'));

            return $s;
        });
    }

    /** Ringkasan transaksi shift: tunai terpisah dari non-tunai; sandbox tidak dihitung sebagai uang asli. */
    public function summary(CashierShift $s): array
    {
        $m = $s->movements()->selectRaw('type, SUM(amount) as total, COUNT(*) as n')->groupBy('type')->get()->keyBy('type');
        $pay = Payment::where('cashier_shift_id', $s->id)->where('status', 'paid')->where('method', 'transfer')->selectRaw('COUNT(*) n, COALESCE(SUM(amount),0) total')->first();

        return [
            'cash_sales' => (int) ($m['sale']->total ?? 0),
            'cash_in' => (int) ($m['in']->total ?? 0),
            'cash_out' => (int) ($m['out']->total ?? 0),
            'cash_refund' => (int) ($m['refund']->total ?? 0),
            'transfer' => (int) $pay->total,
            'transfer_count' => (int) $pay->n,
            'expected_cash' => $s->isOpen() ? $s->computeExpectedCash() : (int) $s->expected_cash,
        ];
    }
}
