<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Validator;

class ReviewRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:Approved,Rejected'],
            'comment' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status must be Approved or Rejected',
            'status.in' => 'Status must be Approved or Rejected',
            'comment.max' => 'Comment cannot be longer than 200 characters',
        ];
    }

    // A reason is required when rejecting
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('status') === 'Rejected' && mb_strlen((string) $this->input('comment')) < 3) {
                    $validator->errors()->add('comment', 'Please enter a reason for rejecting this request.');
                }
            },
        ];
    }
}