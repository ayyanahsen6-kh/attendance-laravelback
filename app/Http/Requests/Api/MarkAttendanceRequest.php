<?php

namespace App\Http\Requests\Api;

use App\Enums\AttendanceAction;
use Illuminate\Validation\Rule;

class MarkAttendanceRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::enum(AttendanceAction::class)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            // A selfie is required only for SIGN_IN
            'selfie' => [
                Rule::requiredIf(fn () => $this->input('action') === AttendanceAction::SignIn->value),
                'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Invalid attendance action',
            'action.enum' => 'Invalid attendance action',
            'latitude.required' => 'Location is required. Please turn on GPS.',
            'latitude.numeric' => 'Location is required. Please turn on GPS.',
            'latitude.between' => 'Invalid location',
            'longitude.required' => 'Location is required. Please turn on GPS.',
            'longitude.numeric' => 'Location is required. Please turn on GPS.',
            'longitude.between' => 'Invalid location',
            'selfie.required' => 'A selfie is required to sign in.',
            'selfie.image' => 'The selfie must be an image.',
            'selfie.mimes' => 'The selfie must be a JPG or PNG image.',
            'selfie.max' => 'The selfie must be 5 MB or smaller.',
            'selfie.uploaded' => 'The selfie could not be uploaded. Please try again.',
        ];
    }
}