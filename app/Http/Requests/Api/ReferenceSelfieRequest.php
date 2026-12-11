<?php

namespace App\Http\Requests\Api;

class ReferenceSelfieRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['selfie' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120']];
    }

    public function messages(): array
    {
        return [
            'selfie.required' => 'Please take a selfie.',
            'selfie.image' => 'The selfie must be an image.',
            'selfie.mimes' => 'The selfie must be a JPG or PNG image.',
            'selfie.max' => 'The selfie must be 5 MB or smaller.',
            'selfie.uploaded' => 'The selfie could not be uploaded. Please try again.',
        ];
    }
}