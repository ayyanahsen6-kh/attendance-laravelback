<?php

namespace App\Http\Requests\Api;

use App\Enums\SelfieReview;
use Illuminate\Validation\Rule;

class AdminAttendanceFilterRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::enum(SelfieReview::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'date.date_format' => 'Date must be in YYYY-MM-DD format',
            'status.enum' => 'Invalid status filter',
        ];
    }
}