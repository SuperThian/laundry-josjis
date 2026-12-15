<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    protected $guarded = [];

    public const TYPE_LABELS = ['sale' => 'Penjualan Tunai', 'in' => 'Kas Masuk', 'out' => 'Kas Keluar', 'refund' => 'Refund Tunai'];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
