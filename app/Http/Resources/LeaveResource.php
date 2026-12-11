<?php

namespace App\Http\Resources;

use App\Support\Iso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'employeeId' => (string) $this->employee_id,
            'date' => $this->leave_date->toDateString(),
            'reason' => $this->reason,
            'status' => $this->status->value,
            'reviewedBy' => $this->reviewed_by === null ? null : (string) $this->reviewed_by,
            'reviewComment' => $this->review_comment,
            'reviewedAt' => Iso::format($this->reviewed_at),
            'createdAt' => Iso::format($this->created_at),
            'updatedAt' => Iso::format($this->updated_at),
            // The 2 keys below only appear on admin endpoints (when the relations are loaded)
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => (string) $this->employee->id,
                'name' => $this->employee->name,
                'username' => $this->employee->username,
                'department' => $this->employee->department,
            ]),
            'reviewerName' => $this->whenLoaded('reviewer', fn () => $this->reviewer->name),
        ];
    }
}