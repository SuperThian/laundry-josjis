<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $guarded = [];

    public const STATUS_LABELS = [
        'pending' => 'Menunggu',
        'in_production' => 'Diproses',
        'ready' => 'Siap Diambil',
        'done' => 'Diserahkan',
        'cancelled' => 'Dibatalkan',
    ];

    protected function casts(): array
    {
        return [
            'deadline_at' => 'datetime',
            'ready_at' => 'datetime',
            'estimated_qty' => 'decimal:2',
            'actual_qty' => 'decimal:2',
            'billed_qty' => 'decimal:2',
            'min_qty' => 'decimal:2',
            'rounding_step' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ServiceVariant::class, 'service_variant_id');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(OrderItemAddon::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(OrderItemStep::class)->orderBy('sort_order');
    }

    public function currentStep(): ?OrderItemStep
    {
        return $this->steps->firstWhere('status', 'in_progress') ?? $this->steps->firstWhere('status', 'pending');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getTotalAttribute(): int
    {
        return $this->line_total + $this->addons_total;
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->price_unit === 'kg' ? 'kg' : 'pcs';
    }

    public function deadlineIndicator(): string
    {
        return self::indicator($this->deadline_at, in_array($this->status, ['ready', 'done', 'cancelled']));
    }

    public static function indicator(?\Carbon\CarbonInterface $deadline, bool $finished): string
    {
        if ($finished) {
            return 'done';
        }
        if (! $deadline) {
            return 'normal';
        }
        if ($deadline->isPast()) {
            return 'late';
        }
        if ($deadline->lte(now()->addMinutes(Setting::int('near_deadline_minutes', 120)))) {
            return 'near';
        }

        return 'normal';
    }
}
