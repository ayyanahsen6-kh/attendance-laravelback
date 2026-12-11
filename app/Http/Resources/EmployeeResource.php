<?php

namespace App\Http\Resources;

use App\Support\Iso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'department' => $this->department,
            'role' => $this->role->value,
            'bid' => $this->bid,
            'isActive' => (bool) $this->is_active,
            'deviceId' => $this->device_id,
            'deviceRegisteredAt' => Iso::format($this->device_registered_at),
            'createdAt' => Iso::format($this->created_at),
            'updatedAt' => Iso::format($this->updated_at),
            'referenceStatus' => $this->reference_status?->value,
            'referenceReviewComment' => $this->reference_review_comment,
        ];
    }
}