<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\BiometricToken;
use App\Models\DeviceHistory;
use App\Models\DeviceRequest;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class DeviceService
{
   // A phone can belong to only one employee in the whole system (across all companies), so this check is global
    public function isUsedByOther(string $deviceId, int $employeeId): bool
    {
        return Employee::where('device_id', $deviceId)->where('id', '<>', $employeeId)->exists();
    }

    public function register(Employee $employee, string $deviceId, ?int $bid = null): Employee
    {
        if ($employee->role === Role::Admin) {
            throw new ApiException(400, 'Admin accounts do not need device verification.');
        }
        // The bid sent by the app is only used for checking. The real bid comes from the employee's own row.
        if ($bid !== null && (int) $employee->bid !== $bid) {
            throw new ApiException(403, 'This account does not belong to this company.');
        }
        if ($employee->device_id !== null && $employee->device_id !== $deviceId) {
            throw new ApiException(403, 'This account is already registered to another device. You can request a device change, and your administrator will review it.');
        }
        if ($employee->device_id === $deviceId) {
            return $employee;
        }
        if ($this->isUsedByOther($deviceId, $employee->id)) {
            throw new ApiException(409, 'This phone is already registered to another employee. Please contact your administrator.');
        }

        $updated = Employee::whereKey($employee->id)->whereNull('device_id')->update([
            'device_id' => $deviceId,
            'device_registered_at' => now(),
        ]);
        if ($updated !== 1) {
            throw new ApiException(409, 'Your device registration just changed. Please try again.');
        }

        return $employee->refresh();
    }

    /** @return array{0: DeviceRequest, 1: bool} [request, wasCreated] */
    public function requestChange(Employee $employee, string $deviceId, string $reason): array
    {
        if ($employee->role === Role::Admin) {
            throw new ApiException(400, 'Admin accounts do not use device registration.');
        }
        if ($employee->device_id === null) {
            throw new ApiException(400, 'You have no registered device yet. Please verify this phone instead.');
        }
        if ($employee->device_id === $deviceId) {
            throw new ApiException(400, 'This is already your registered device.');
        }
        if ($this->isUsedByOther($deviceId, $employee->id)) {
            throw new ApiException(409, 'This phone is registered to another employee. Please contact your administrator.');
        }

        $pending = DeviceRequest::where('employee_id', $employee->id)
            ->where('status', RequestStatus::Pending->value)->first();

        if ($pending) {
            $pending->update(['new_device_id' => $deviceId, 'reason' => $reason]);
            return [$pending->refresh(), false];
        }

        $created = DeviceRequest::create([
            'employee_id' => $employee->id,
            'new_device_id' => $deviceId,
            'reason' => $reason,
            'status' => RequestStatus::Pending,
        ])->refresh();

        return [$created, true];
    }

    public function latestRequestOf(Employee $employee): ?DeviceRequest
    {
        return DeviceRequest::where('employee_id', $employee->id)
            ->orderByDesc('created_at')->orderByDesc('id')->first();
    }

    // The DeviceRequest scope (ScopedToBranch) shows an admin only their own branch's requests
    public function listRequests(?RequestStatus $status)
    {
        return DeviceRequest::with(['employee', 'reviewer'])
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    public function review(int $id, RequestStatus $status, string $comment, Employee $admin): DeviceRequest
    {
        DB::transaction(function () use ($id, $status, $comment, $admin) {
            $request = DeviceRequest::whereKey($id)->lockForUpdate()->first();

            if (!$request) {
                throw new ApiException(404, 'Device request not found');
            }
            if ($request->status !== RequestStatus::Pending) {
                throw new ApiException(409, 'This request has already been reviewed.');
            }

            if ($status === RequestStatus::Approved) {
                if ($this->isUsedByOther($request->new_device_id, $request->employee_id)) {
                    throw new ApiException(409, "This phone is already registered to another employee. Reject the request, or reset that employee's device first.");
                }
                $this->replaceDevice($request->employee_id, $request->new_device_id, $admin->id, 'Changed with admin approval');
            }

            $request->update([
                'status' => $status,
                'review_comment' => $comment,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        });

        return DeviceRequest::with(['employee', 'reviewer'])->findOrFail($id);
    }

    public function reset(int $employeeId, Employee $admin): Employee
    {
        DB::transaction(function () use ($employeeId, $admin) {
       // An admin can only reset the phone of an employee in their own branch
            $employee = Employee::whereKey($employeeId)->sameBid($admin)->lockForUpdate()->first();

            if (!$employee || $employee->role !== Role::Employee) {
                throw new ApiException(404, 'Employee not found');
            }
            if ($employee->device_id === null) {
                throw new ApiException(409, 'This employee has no registered device.');
            }

            $this->replaceDevice($employeeId, null, $admin->id, 'Reset by admin');
        });

        return Employee::findOrFail($employeeId);
    }

    // Only called inside a transaction
    private function replaceDevice(int $employeeId, ?string $newDeviceId, int $adminId, string $reason): void
    {
        $employee = Employee::whereKey($employeeId)->lockForUpdate()->first();
        if (!$employee) {
            throw new ApiException(404, 'Employee not found');
        }

        if ($employee->device_id) {
            DeviceHistory::create([
                'employee_id' => $employeeId,
                'device_id' => $employee->device_id,
                'registered_at' => $employee->device_registered_at,
                'removed_by' => $adminId,
                'reason' => $reason,
                'removed_at' => now(),
            ]);
        }

        $employee->update([
            'device_id' => $newDeviceId,
            'device_registered_at' => $newDeviceId ? now() : null,
        ]);

        BiometricToken::where('employee_id', $employeeId)->delete();
    }
}