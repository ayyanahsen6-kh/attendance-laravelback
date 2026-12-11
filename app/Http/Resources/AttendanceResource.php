<?php

namespace App\Http\Resources;

use App\Support\Iso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'employeeId' => (string) $this->employee_id,
            'action' => $this->action->value,
            'timestamp' => Iso::format($this->recorded_at),
            'workDate' => $this->work_date->toDateString(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'reviewStatus' => $this->review_status?->value,
        ];
    }
}