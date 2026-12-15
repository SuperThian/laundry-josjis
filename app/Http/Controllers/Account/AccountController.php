<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function profile(Request $r)
    {
        return view('account.profile', ['user' => $r->user(), 'customer' => $r->user()->customer]);
    }

    public function updateProfile(Request $r)
    {
        $u = $r->user();
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($u->id)],
            'current_password' => ['nullable', 'string'],
        ], ['name.required' => 'Nama wajib diisi.', 'phone.required' => 'Nomor HP wajib diisi.', 'phone.regex' => 'Nomor HP tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.', 'email.email' => 'Format email tidak valid.']);

        if ($d['email'] !== $u->email && ! Hash::check((string) ($d['current_password'] ?? ''), $u->password)) {
            throw ValidationException::withMessages(['current_password' => 'Untuk mengganti email, masukkan password saat ini dengan benar.']);
        }
        $u->update(['name' => $d['name'], 'phone' => $d['phone'], 'email' => $d['email']]);
        $u->customer()->updateOrCreate([], ['name' => $d['name'], 'phone' => $d['phone'], 'email' => $d['email']]);

        return back()->with('success', 'Profil diperbarui.');
    }

    public function updatePassword(Request $r)
    {
        $d = $r->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], ['current_password.required' => 'Password saat ini wajib diisi.', 'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.', 'password.min' => 'Password minimal 8 karakter.']);
        if (! Hash::check($d['current_password'], $r->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'Password saat ini salah.']);
        }
        $r->user()->update(['password' => $d['password']]);

        return back()->with('success', 'Password berhasil diubah.');
    }

    public function orders(Request $r)
    {
        $q = Order::forCustomer($r->user()->customer)->latest('id');
        if ($r->filled('status') && array_key_exists($r->query('status'), Order::STATUS_LABELS)) {
            $q->where('status', $r->query('status'));
        }

        return view('account.orders', ['orders' => $q->paginate(10)->withQueryString(), 'status' => $r->query('status')]);
    }

    public function show(Request $r, Order $order)
    {
        abort_unless($r->user()->can('view', $order), 404);
        $order->load('items.addons', 'items.steps');

        return view('account.order', ['order' => $order, 'canCancel' => $r->user()->can('cancelSelf', $order)]);
    }

    public function cancel(Request $r, Order $order, OrderService $orders)
    {
        abort_unless($r->user()->can('cancelSelf', $order), 403, 'Pesanan ini tidak dapat dibatalkan mandiri.');
        $d = $r->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Tuliskan alasan pembatalan.']);
        $orders->cancel($order, $d['reason'], 'customer', $r->user());

        return redirect()->route('account.orders.show', $order)->with('success', 'Pesanan dibatalkan.');
    }

    public function claim(Request $r, OrderService $orders)
    {
        $d = $r->validate(['order_no' => ['required', 'string', 'max:40'], 'pickup_code' => ['required', 'string', 'max:20']],
            ['order_no.required' => 'Nomor pesanan wajib diisi.', 'pickup_code.required' => 'Kode pengambilan wajib diisi.']);
        $order = $orders->claim($r->user(), $d['order_no'], $d['pickup_code']);

        return redirect()->route('account.orders.show', $order)->with('success', 'Pesanan '.$order->order_no.' berhasil ditautkan ke akun Anda.');
    }
}
