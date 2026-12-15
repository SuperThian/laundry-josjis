<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $guarded = [];

    public const METHOD_LABELS = ['cash' => 'Tunai', 'transfer' => 'Transfer Manual', 'midtrans' => 'Midtrans Sandbox'];

    public const STATUS_LABELS = [
        'pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'expired' => 'Expired', 'duplicate' => 'Pembayaran Ganda',
    ];

    protected function casts(): array
    {
        return [
            'raw_notification' => 'array',
            'paid_at' => 'datetime',
            'is_sandbox' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHOD_LABELS[$this->method] ?? $this->method;
    }
}
