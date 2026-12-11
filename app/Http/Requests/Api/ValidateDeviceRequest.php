<?php

namespace App\Http\Requests\Api;

class ValidateDeviceRequest extends DeviceIdRequest
{
    public function rules(): array
    {
        return parent::rules() + ['bid' => ['nullable', 'integer']];
    }

    public function messages(): array
    {
        return parent::messages() + ['bid.integer' => 'Invalid company code'];
    }
}