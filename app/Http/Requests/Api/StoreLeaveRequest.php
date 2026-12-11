<?php

namespace App\Http\Requests\Api;

class StoreLeaveRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'date'],
            'reason' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Please select a valid date',
            'date.date_format' => 'Please select a valid date',
            'date.date' => 'Please select a valid date',
            'reason.required' => 'Please enter a reason',
            'reason.min' => 'Please enter a reason (at least 5 characters)',
            'reason.max' => 'Reason cannot be longer than 200 characters',
        ];
    }
}