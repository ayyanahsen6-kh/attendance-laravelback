<?php

namespace App\Http\Resources;

use App\Support\Iso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class AdminAttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'employeeId' => (string) $this->employee_id,
            'timestamp' => Iso::format($this->recorded_at),
            'workDate' => $this->work_date->toDateString(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'reviewStatus' => $this->review_status?->value,
            'reviewComment' => $this->review_comment,
            'reviewedAt' => Iso::format($this->reviewed_at),
            'selfieUrl' => $this->selfie_path
                ? URL::temporarySignedRoute('files.attendance', now()->addMinutes(10), ['id' => $this->id])
                : null,
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => (string) $this->employee->id,
                'name' => $this->employee->name,
                'username' => $this->employee->username,
                'department' => $this->employee->department,
                'referenceSelfieUrl' => $this->employee->reference_selfie_path
                    ? URL::temporarySignedRoute('files.reference', now()->addMinutes(10), ['id' => $this->employee->id])
                    : null,
            ]),
        ];
    }
}