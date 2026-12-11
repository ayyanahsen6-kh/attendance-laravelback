<?php

namespace App\Http\Resources;

use App\Support\Iso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'employeeId' => (string) $this->employee_id,
            'newDeviceId' => $this->new_device_id,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'reviewedBy' => $this->reviewed_by === null ? null : (string) $this->reviewed_by,
            'reviewComment' => $this->review_comment,
            'reviewedAt' => Iso::format($this->reviewed_at),
            'createdAt' => Iso::format($this->created_at),
            'updatedAt' => Iso::format($this->updated_at),
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => (string) $this->employee->id,
                'name' => $this->employee->name,
                'username' => $this->employee->username,
                'department' => $this->employee->department,
                'currentDeviceId' => $this->employee->device_id,
            ]),
            'reviewerName' => $this->whenLoaded('reviewer', fn () => $this->reviewer->name),
        ];
    }
}