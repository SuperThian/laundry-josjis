<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $guarded = [];

    public const STATUS_LABELS = ['requested' => 'Diajukan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'completed' => 'Selesai'];

    public const METHOD_LABELS = ['cash' => 'Tunai', 'transfer' => 'Transfer Manual', 'midtrans_sandbox' => 'Simulasi Sandbox'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'completed_at' => 'datetime', 'is_sandbox' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
