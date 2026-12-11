<?php

namespace App\Http\Requests\Api;

use App\Enums\RequestStatus;
use Illuminate\Validation\Rule;

class StatusFilterRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['status' => ['nullable', Rule::enum(RequestStatus::class)]];
    }

    public function messages(): array
    {
        return ['status.enum' => 'Invalid status filter'];
    }
}