<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    protected $guarded = [];

    public const STATUS_LABELS = ['open' => 'Baru', 'in_review' => 'Ditinjau', 'resolved' => 'Selesai', 'rejected' => 'Ditolak'];

    public const TYPE_LABELS = ['complaint' => 'Komplain', 'cancellation_request' => 'Permintaan Pembatalan'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
