<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['employee_id', 'device_id', 'registered_at', 'removed_by', 'reason', 'removed_at'];

    protected function casts(): array
    {
        return ['registered_at' => 'datetime', 'removed_at' => 'datetime'];
    }
}