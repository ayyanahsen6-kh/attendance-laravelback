<?php

namespace App\Models;

use App\Enums\AttendanceAction;
use App\Enums\SelfieReview;
use App\Models\Concerns\ScopedToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    use ScopedToBranch;

    public const CREATED_AT = 'recorded_at';
    public const UPDATED_AT = null;

    protected $fillable = [
        'employee_id', 'action', 'work_date', 'latitude', 'longitude',
        'selfie_path', 'review_status', 'review_comment', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'action' => AttendanceAction::class,
            'work_date' => 'date:Y-m-d',
            'recorded_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'review_status' => SelfieReview::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}