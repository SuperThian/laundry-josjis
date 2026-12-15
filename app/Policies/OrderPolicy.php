<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** Staf dengan permission atau pelanggan pemilik pesanan. */
    public function view(User $u, Order $o): bool
    {
        return $this->staffView($u) || $this->owns($u, $o);
    }

    public function owns(User $u, Order $o): bool
    {
        return $u->customer && $o->customer_id === $u->customer->id;
    }

    private function staffView(User $u): bool
    {
        return $u->is_active && $u->isStaff() && $u->can('orders.view');
    }

    /** Pelanggan hanya dapat membatalkan mandiri sebelum datang. */
    public function cancelSelf(User $u, Order $o): bool
    {
        return $this->owns($u, $o) && $o->isPreArrival();
    }

    public function manage(User $u, Order $o): bool
    {
        return $u->is_active && $u->isStaff() && $u->can('orders.manage');
    }
}
