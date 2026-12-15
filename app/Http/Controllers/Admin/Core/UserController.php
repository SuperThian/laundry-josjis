<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Manajemen pengguna: khusus Super Admin. */
class UserController extends Controller
{
    private const ROLES = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'customer' => 'Customer'];

    private function guard(Request $r): void
    {
        abort_unless($r->user()->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengelola pengguna.');
    }

    public function index(Request $r)
    {
        $this->guard($r);
        $q = User::with('roles')->latest('id');
        $role = $r->query('role', 'staff');
        if ($role === 'staff') {
            $q->role(['super_admin', 'admin']);
        } elseif (isset(self::ROLES[$role])) {
            $q->role($role);
        }
        if ($s = trim((string) $r->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
        }

        return view('admin.users.index', ['users' => $q->paginate(20)->withQueryString(), 'roleLabels' => self::ROLES, 'role' => $role]);
    }

    public function create(Request $r)
    {
        $this->guard($r);

        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roleLabels' => self::ROLES, 'currentRole' => 'admin']);
    }

    public function store(Request $r)
    {
        $this->guard($r);
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);
        $user = User::create(['name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null, 'password' => $d['password'], 'is_active' => true, 'email_verified_at' => now()]);
        $user->assignRole($d['role']);
        if ($d['role'] === 'customer') {
            $user->customer()->create(['name' => $user->name, 'phone' => $user->phone, 'email' => $user->email]);
        }
        ActivityLog::record('user.created', $user, 'Pengguna '.$user->email.' dibuat sebagai '.$d['role']);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna dibuat.');
    }

    public function edit(Request $r, User $user)
    {
        $this->guard($r);

        return view('admin.users.form', ['user' => $user, 'roleLabels' => self::ROLES, 'currentRole' => $user->roles->first()?->name ?? 'customer']);
    }

    public function update(Request $r, User $user)
    {
        $this->guard($r);
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ]);
        $active = $r->boolean('is_active');
        $self = $user->is($r->user());
        $currentRole = $user->roles->first()?->name;

        // Lindungi Super Admin dari kehilangan akses sendiri dan pastikan selalu ada Super Admin aktif.
        if ($self && ($d['role'] !== 'super_admin' || ! $active)) {
            throw ValidationException::withMessages(['role' => 'Anda tidak dapat menurunkan peran atau menonaktifkan akun Anda sendiri.']);
        }
        if ($currentRole === 'super_admin' && ($d['role'] !== 'super_admin' || ! $active)) {
            $others = User::role('super_admin')->where('is_active', true)->where('id', '!=', $user->id)->count();
            if ($others === 0) {
                throw ValidationException::withMessages(['role' => 'Harus ada minimal satu Super Admin aktif.']);
            }
        }

        $before = ['role' => $currentRole, 'active' => $user->is_active];
        $attrs = ['name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null, 'is_active' => $active];
        if (! empty($d['password'])) {
            $attrs['password'] = $d['password'];
        }
        $user->update($attrs);
        $user->syncRoles([$d['role']]);
        if ($d['role'] === 'customer' && ! $user->customer) {
            $user->customer()->create(['name' => $user->name, 'phone' => $user->phone, 'email' => $user->email]);
        }
        ActivityLog::record('user.updated', $user, 'Pengguna '.$user->email.' diperbarui', ['before' => $before, 'after' => ['role' => $d['role'], 'active' => $active], 'password_changed' => ! empty($d['password'])]);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna diperbarui.');
    }
}
