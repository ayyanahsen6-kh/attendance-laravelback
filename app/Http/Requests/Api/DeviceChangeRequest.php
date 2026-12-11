<?php

namespace App\Http\Requests\Api;

class DeviceChangeRequest extends DeviceIdRequest
{
    public function rules(): array
    {
        return parent::rules() + ['reason' => ['nullable', 'string', 'max:200']];
    }

    public function messages(): array
    {
        return parent::messages() + ['reason.max' => 'Reason cannot be longer than 200 characters'];
    }
}