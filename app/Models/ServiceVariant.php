<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceVariant extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_closed' => 'boolean', 'is_default' => 'boolean', 'price' => 'integer'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function speed(): BelongsTo
    {
        return $this->belongsTo(SpeedOption::class, 'speed_option_id');
    }
}
