<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/** Super Admin mengatur permission role Admin. Permission khusus Super Admin tidak dapat diberikan. */
class RoleController extends Controller
{
    private function guard(Request $r): void
    {
        abort_unless($r->user()->isSuperAdmin(), 403);
    }

    public function index(Request $r)
    {
        $this->guard($r);
        $admin = Role::findByName('admin');

        return view('admin.roles.index', [
            'groups' => Permissions::GROUPS,
            'superOnly' => Permissions::SUPER_ONLY,
            'granted' => $admin->permissions->pluck('name')->all(),
            'adminUsers' => \App\Models\User::role('admin')->count(),
        ]);
    }

    public function update(Request $r)
    {
        $this->guard($r);
        $r->validate(['permissions' => ['nullable', 'array'], 'permissions.*' => ['string']]);
        // Hanya permission yang boleh diberikan ke Admin; sisanya diabaikan (cegah privilege escalation).
        $new = array_values(array_intersect($r->input('permissions', []), Permissions::grantableToAdmin()));
        $admin = Role::findByName('admin');
        $before = $admin->permissions->pluck('name')->all();
        $admin->syncPermissions($new);
        ActivityLog::record('role.updated', $admin, 'Permission role Admin diperbarui', [
            'ditambah' => array_values(array_diff($new, $before)), 'dicabut' => array_values(array_diff($before, $new)),
        ]);

        return back()->with('success', 'Permission Admin disimpan. Berlaku pada permintaan berikutnya.');
    }
}
