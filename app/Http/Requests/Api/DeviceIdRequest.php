<?php

namespace App\Http\Requests\Api;

class DeviceIdRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['deviceId' => ['required', 'string', 'min:8', 'max:100']];
    }

    public function messages(): array
    {
        return [
            'deviceId.required' => 'Invalid device ID',
            'deviceId.string' => 'Invalid device ID',
            'deviceId.min' => 'Invalid device ID',
            'deviceId.max' => 'Invalid device ID',
        ];
    }
}