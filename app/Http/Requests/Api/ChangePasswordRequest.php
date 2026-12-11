<?php

namespace App\Http\Requests\Api;

class ChangePasswordRequest extends ApiRequest
{
    public function rules(): array
    {
        // Admins need a longer password than employees
        $min = $this->user()?->isAdmin() ? 12 : 8;

        return [
            'currentPassword' => ['required', 'string', 'max:255'],
            'newPassword' => ['required', 'string', "min:$min", 'max:255', 'different:currentPassword'],
        ];
    }

    public function messages(): array
    {
        $min = $this->user()?->isAdmin() ? 12 : 8;

        return [
            'currentPassword.required' => 'Please enter your current password',
            'currentPassword.max' => 'Current password is incorrect',
            'newPassword.required' => 'Please enter a new password',
            'newPassword.min' => "The new password must be at least $min characters",
            'newPassword.max' => 'The new password is too long',
            'newPassword.different' => 'The new password must be different from the current one',
        ];
    }
}