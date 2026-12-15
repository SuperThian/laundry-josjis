<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\ActivityLog;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends OpsController
{
    public function index(Request $r)
    {
        $term = trim((string) $r->query('q'));
        $like = $this->like($term);
        $q = Customer::where('is_generic', false)
            ->withCount(['orders as orders_n' => fn ($o) => $o->whereNotIn('status', ['cancelled', 'no_show'])])
            ->withSum(['orders as spend' => fn ($o) => $o->whereNotIn('status', ['cancelled', 'no_show'])], 'total')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like)));
        [$col, $dir] = $this->sort($r, ['name', 'orders_n', 'spend', 'created_at'], 'name', 'asc');

        return view('admin.customers.index', ['customers' => $q->orderBy($col, $dir)->orderBy('id')->paginate(20)->withQueryString(), 'sort' => [$col, $dir], 'term' => $term]);
    }

    public function create()
    {
        return view('admin.customers.form', ['customer' => new Customer]);
    }

    private function rules(?Customer $c = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('customers', 'phone')->where('is_generic', false)->ignore($c?->id)],
            'email' => ['nullable', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private const MESSAGES = ['name.required' => 'Nama wajib diisi.', 'phone.unique' => 'Nomor HP sudah terdaftar pada pelanggan lain.', 'email.email' => 'Format email tidak valid.'];

    public function store(Request $r)
    {
        $this->allow('customers.manage');
        $c = Customer::create($r->validate($this->rules(), self::MESSAGES));
        ActivityLog::record('customer.created', $c, 'Pelanggan '.$c->name.' ditambahkan');

        return redirect()->route('admin.customers.show', $c)->with('success', 'Pelanggan ditambahkan.');
    }

    public function show(Customer $customer)
    {
        $customer->load('user');
        $orders = $customer->orders()->latest('id')->paginate(10);
        $stats = $customer->orders()->whereNotIn('status', ['cancelled', 'no_show'])->selectRaw('COUNT(*) n, COALESCE(SUM(total),0) spend')->first();

        return view('admin.customers.show', ['customer' => $customer, 'orders' => $orders, 'stats' => $stats]);
    }

    public function edit(Customer $customer)
    {
        abort_if($customer->is_generic, 403, 'Pelanggan Umum tidak dapat diubah.');

        return view('admin.customers.form', ['customer' => $customer]);
    }

    public function update(Request $r, Customer $customer)
    {
        $this->allow('customers.manage');
        abort_if($customer->is_generic, 403, 'Pelanggan Umum tidak dapat diubah.');
        $customer->update($r->validate($this->rules($customer), self::MESSAGES));
        ActivityLog::record('customer.updated', $customer, 'Pelanggan '.$customer->name.' diperbarui');

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Data pelanggan disimpan.');
    }

    public function destroy(Customer $customer)
    {
        $this->allow('customers.manage');
        abort_if($customer->is_generic, 403, 'Pelanggan Umum tidak dapat dihapus.');
        if ($customer->orders()->exists()) {
            return back()->with('error', 'Pelanggan yang memiliki pesanan tidak dapat dihapus.');
        }
        if ($customer->user_id) {
            return back()->with('error', 'Pelanggan memiliki akun terdaftar dan tidak dapat dihapus dari sini.');
        }
        $customer->delete();
        ActivityLog::record('customer.deleted', null, 'Pelanggan '.$customer->name.' dihapus');

        return redirect()->route('admin.customers.index')->with('success', 'Pelanggan dihapus.');
    }
}
