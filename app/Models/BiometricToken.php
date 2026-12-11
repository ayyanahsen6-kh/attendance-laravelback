<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricToken extends Model
{
    public $timestamps = false;

    protected $fillable = ['employee_id', 'token_hash', 'device_id', 'created_at', 'last_used_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'last_used_at' => 'datetime'];
    }
}