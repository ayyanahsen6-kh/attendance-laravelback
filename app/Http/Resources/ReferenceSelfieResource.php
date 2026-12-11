<?php

namespace App\Http\Resources;

use App\Support\Iso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class ReferenceSelfieResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'employeeId' => (string) $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'department' => $this->department,
            'status' => $this->reference_status->value,
            // A link that works for 10 minutes (can be used directly in <img src>)
            'selfieUrl' => $this->reference_selfie_path
                ? URL::temporarySignedRoute('files.reference', now()->addMinutes(10), ['id' => $this->id])
                : null,
            'submittedAt' => Iso::format($this->reference_submitted_at),
            'reviewComment' => $this->reference_review_comment,
            'reviewedAt' => Iso::format($this->reference_reviewed_at),
        ];
    }
}