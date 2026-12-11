<?php

namespace App\Http\Requests\Api;

use Illuminate\Support\Str;

class LoginRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => Str::lower($this->input('username'))]);
        }
    }

    public function rules(): array
    {
                return ['username' => ['required', 'string', 'max:50'], 'password' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
                return [
            'username.required' => 'Username is required',
            'username.max' => 'Username or password is incorrect',
            'password.required' => 'Password is required',
            'password.max' => 'Username or password is incorrect',
        ];
    }
}