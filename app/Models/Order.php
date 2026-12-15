<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $guarded = [];

    public const STATUS_LABELS = [
        'pending_confirmation' => 'Menunggu Konfirmasi',
        'awaiting_arrival' => 'Menunggu Kedatangan',
        'received' => 'Cucian Diterima',
        'weighing' => 'Penimbangan',
        'invoice_approved' => 'Invoice Disetujui',
        'in_production' => 'Produksi',
        'quality_control' => 'Quality Control',
        'packing' => 'Packing',
        'ready_for_pickup' => 'Siap Diambil',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'no_show' => 'No Show',
    ];

    public const PAYMENT_LABELS = [
        'unpaid' => 'Belum Dibayar',
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Lunas',
        'failed' => 'Gagal',
        'expired' => 'Kedaluwarsa',
        'partially_refunded' => 'Refund Sebagian',
        'refunded' => 'Refund Penuh',
    ];

    public const SOURCE_LABELS = ['website' => 'Website', 'walk_in' => 'Walk-in', 'whatsapp' => 'WhatsApp'];

    /** Status sebelum cucian diterima. */
    public const PRE_ARRIVAL = ['pending_confirmation', 'awaiting_arrival'];

    /** Status di mana pembatalan oleh Admin masih diizinkan (belum diproses). */
    public const CANCELLABLE_BY_ADMIN = ['pending_confirmation', 'awaiting_arrival', 'received', 'weighing', 'invoice_approved'];

    public const TERMINAL = ['completed', 'cancelled', 'no_show'];

    protected function casts(): array
    {
        return [
            'arrival_at' => 'datetime',
            'received_at' => 'datetime',
            'weighed_at' => 'datetime',
            'invoice_approved_at' => 'datetime',
            'deadline_at' => 'datetime',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'no_show_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->where('status', '!=', 'void')->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->latest('id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_LABELS[$this->payment_status] ?? $this->payment_status;
    }

    public function getSourceLabelAttribute(): string
    {
        return self::SOURCE_LABELS[$this->source] ?? $this->source;
    }

    public function getNetPaidAttribute(): int
    {
        return max(0, $this->paid_total - $this->refunded_total);
    }

    public function getBalanceAttribute(): int
    {
        if (in_array($this->status, ['cancelled', 'no_show'])) {
            return 0;
        }

        return max(0, $this->total - $this->paid_total + $this->refunded_total);
    }

    public function isPreArrival(): bool
    {
        return in_array($this->status, self::PRE_ARRIVAL, true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL, true);
    }

    /** Total final sudah ada (invoice terbit). */
    public function hasInvoice(): bool
    {
        return $this->invoices()->where('status', '!=', 'void')->exists();
    }

    /** Indikator deadline: normal | near | late | done. */
    public function deadlineIndicator(): string
    {
        return OrderItem::indicator($this->deadline_at, $this->isTerminal() || in_array($this->status, ['ready_for_pickup']));
    }

    public function scopeActive($q)
    {
        return $q->whereNotIn('status', self::TERMINAL);
    }

    public function scopeForCustomer($q, ?Customer $c)
    {
        return $q->where('customer_id', $c?->id ?? 0);
    }
}
