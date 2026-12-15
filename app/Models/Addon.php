<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Addon extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price' => 'integer'];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_addons');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function getUnitLabelAttribute(): string
    {
        return ['order' => '/order', 'kg' => '/kg', 'pcs' => '/pcs'][$this->unit] ?? '';
    }
}
