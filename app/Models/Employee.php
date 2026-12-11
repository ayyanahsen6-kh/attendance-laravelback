<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Employee extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'name', 'username', 'password', 'department', 'role',
        'is_active', 'device_id', 'device_registered_at',
        'bid',
        'reference_selfie_path', 'reference_status', 'reference_submitted_at',
        'reference_reviewed_by', 'reference_review_comment', 'reference_reviewed_at',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'device_registered_at' => 'datetime',
            'reference_status' => RequestStatus::class,
            'reference_submitted_at' => 'datetime',
            'reference_reviewed_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'bid');
    }

    // An admin only sees employees of their own branch (if bid is empty, they see nothing)
    public function scopeSameBid($query, Employee $admin)
    {
        return $admin->bid === null
            ? $query->whereRaw('1 = 0')
            : $query->where('bid', $admin->bid);
    }
}