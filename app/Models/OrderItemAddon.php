<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItemAddon extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2'];
    }
}
