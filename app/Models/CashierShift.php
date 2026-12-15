<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashierShift extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /** Kas yang seharusnya ada: saldo awal + penjualan tunai + kas masuk - kas keluar - refund tunai. */
    public function computeExpectedCash(): int
    {
        $m = $this->movements()->selectRaw('type, SUM(amount) as total')->groupBy('type')->pluck('total', 'type');

        return (int) ($this->opening_cash + ($m['sale'] ?? 0) + ($m['in'] ?? 0) - ($m['out'] ?? 0) - ($m['refund'] ?? 0));
    }
}
