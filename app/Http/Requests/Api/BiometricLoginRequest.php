<?php

namespace App\Http\Requests\Api;

class BiometricLoginRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['biometricToken' => ['required', 'string', 'size:64']];
    }

    public function messages(): array
    {
        return [
            'biometricToken.required' => 'Invalid fingerprint login',
            'biometricToken.string' => 'Invalid fingerprint login',
            'biometricToken.size' => 'Invalid fingerprint login',
        ];
    }
}