<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Models\Concerns\ScopedToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use ScopedToBranch;

    protected $fillable = [
        'employee_id', 'leave_date', 'reason', 'status',
        'reviewed_by', 'review_comment', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'leave_date' => 'date:Y-m-d',
            'status' => RequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reviewed_by');
    }
}