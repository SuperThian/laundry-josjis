<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperatingHour extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_closed' => 'boolean'];
    }
}
