<?php

namespace App\Http\Requests\Api;

use App\Exceptions\ApiException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // On validation failure: 400 + the first message (like the old zod behaviour)
    protected function failedValidation(Validator $validator): void
    {
        throw new ApiException(400, $validator->errors()->first());
    }
}