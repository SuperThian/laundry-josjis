<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\CashierShift;
use App\Models\Payment;
use App\Models\User;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class ShiftController extends OpsController
{
    public function __construct(private ShiftService $shifts) {}

    /** Admin hanya boleh mengakses shift miliknya; Super Admin semua. */
    private function authorizeShift(CashierShift $s): void
    {
        abort_unless(auth()->user()->isSuperAdmin() || $s->user_id === auth()->id(), 403, 'Anda hanya dapat mengakses shift Anda sendiri.');
    }

    private function authorizeOwner(CashierShift $s): void
    {
        abort_unless($s->user_id === auth()->id(), 403, 'Hanya pemilik shift yang dapat melakukan tindakan ini.');
    }

    public function index(Request $r)
    {
        $user = auth()->user();
        [$from, $to] = $this->range($r);
        $current = $this->shifts->current($user);
        $history = CashierShift::with('user')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($user->isSuperAdmin() && $r->integer('user'), fn ($q, $u) => $q->where('user_id', $u))
            ->when($from, fn ($q) => $q->where('opened_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('opened_at', '<', $to->copy()->addDay()))
            ->latest('opened_at')->paginate(15)->withQueryString();

        return view('admin.shifts.index', [
            'current' => $current, 'summary' => $current ? $this->shifts->summary($current) : null,
            'movements' => $current ? $current->movements()->latest('id')->limit(30)->get() : collect(),
            'history' => $history, 'suggested' => now()->hour < 15 ? 1 : 2,
            'users' => $user->isSuperAdmin() ? User::whereIn('id', CashierShift::select('user_id'))->orderBy('name')->get(['id', 'name']) : collect(),
            'filters' => $r->only('from', 'to', 'user'),
        ]);
    }

    public function open(Request $r)
    {
        $d = $r->validate(['opening_cash' => ['required', 'integer', 'min:0'], 'shift_no' => ['required', 'in:1,2']],
            ['opening_cash.required' => 'Saldo awal wajib diisi.', 'opening_cash.integer' => 'Saldo awal harus berupa angka bulat.']);
        $this->shifts->open($r->user(), (int) $d['opening_cash'], (int) $d['shift_no']);

        return redirect()->route('admin.shifts.index')->with('success', 'Shift dibuka.');
    }

    public function movement(Request $r, CashierShift $shift)
    {
        $this->authorizeOwner($shift);
        $d = $r->validate(['type' => ['required', 'in:in,out'], 'amount' => ['required', 'integer', 'min:1'], 'description' => ['required', 'string', 'max:200']],
            ['description.required' => 'Keterangan wajib diisi.', 'amount.required' => 'Nominal wajib diisi.']);
        $this->shifts->movement($shift, $d['type'], (int) $d['amount'], $d['description'], $r->user());

        return back()->with('success', $d['type'] === 'in' ? 'Kas masuk dicatat.' : 'Kas keluar dicatat.');
    }

    public function close(Request $r, CashierShift $shift)
    {
        $this->authorizeOwner($shift);
        $d = $r->validate(['counted_cash' => ['required', 'integer', 'min:0'], 'note' => ['nullable', 'string', 'max:500']],
            ['counted_cash.required' => 'Isi jumlah uang tunai hasil hitung.']);
        $s = $this->shifts->close($shift, (int) $d['counted_cash'], $d['note'] ?? null);

        return redirect()->route('admin.shifts.show', $s)->with($s->difference == 0 ? 'success' : 'warning', $s->difference == 0 ? 'Shift ditutup. Kas sesuai.' : 'Shift ditutup dengan selisih '.rupiah(abs($s->difference)).($s->difference > 0 ? ' (lebih).' : ' (kurang).'));
    }

    public function show(CashierShift $shift)
    {
        $this->authorizeShift($shift);
        $shift->load('user');

        return view('admin.shifts.show', [
            'shift' => $shift, 'summary' => $this->shifts->summary($shift),
            'movements' => $shift->movements()->with('user')->orderBy('id')->get(),
            'payments' => Payment::with('order')->where('cashier_shift_id', $shift->id)->where('status', 'paid')->orderBy('paid_at')->get(),
        ]);
    }
}
