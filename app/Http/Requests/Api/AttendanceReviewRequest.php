<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Validator;

class AttendanceReviewRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:Approved,Flagged'],
            'comment' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status must be Approved or Flagged',
            'status.in' => 'Status must be Approved or Flagged',
            'comment.max' => 'Comment cannot be longer than 200 characters',
        ];
    }

    // A reason is required when flagging
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('status') === 'Flagged' && mb_strlen((string) $this->input('comment')) < 3) {
                    $validator->errors()->add('comment', 'Please enter a reason for flagging this attendance.');
                }
            },
        ];
    }
}