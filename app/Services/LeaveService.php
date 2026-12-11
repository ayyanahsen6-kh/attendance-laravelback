<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Exceptions\ApiException;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Support\WorkDate;
use Illuminate\Database\Eloquent\Collection;

class LeaveService
{
    public function listFor(Employee $employee): Collection
    {
        return LeaveRequest::where('employee_id', $employee->id)
            ->orderByDesc('leave_date')->orderByDesc('id')->get();
    }

    public function create(Employee $employee, string $date, string $reason): LeaveRequest
    {
        if ($date < WorkDate::today()) {
            throw new ApiException(400, 'You cannot request leave for a past date');
        }

        // The employee can never set the status, it is always Pending
        return LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_date' => $date,
            'reason' => $reason,
            'status' => RequestStatus::Pending,
        ])->refresh();
    }

    public function listAll(?RequestStatus $status): Collection
    {
        return LeaveRequest::with(['employee', 'reviewer'])
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    public function find(int $id): LeaveRequest
    {
        return LeaveRequest::with(['employee', 'reviewer'])->find($id)
            ?? throw new ApiException(404, 'Leave request not found');
    }

    public function review(int $id, RequestStatus $status, string $comment, Employee $admin): LeaveRequest
    {
        // Only Pending requests can be decided: two admins cannot decide the same request
        $updated = LeaveRequest::whereKey($id)
            ->where('status', RequestStatus::Pending->value)
            ->update([
                'status' => $status->value,
                'review_comment' => $comment,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

        if ($updated !== 1) {
            $this->find($id);  // 404 if it does not exist
            throw new ApiException(409, 'This leave request has already been reviewed.');
        }

        return $this->find($id);
    }
}