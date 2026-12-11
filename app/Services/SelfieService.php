<?php

namespace App\Services;

use App\Enums\AttendanceAction;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Enums\SelfieReview;
use App\Exceptions\ApiException;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SelfieService
{
    // storage/app/private: no public link
    private const DISK = 'local';

    // ---------- Reference selfie (employee) ----------

    public function storeReference(Employee $employee, UploadedFile $file): Employee
    {
        if ($employee->reference_status === RequestStatus::Approved) {
            throw new ApiException(409, 'Your reference selfie is already approved. Ask your administrator to reset it.');
        }

        $old = $employee->reference_selfie_path;
        $path = $file->store("selfies/reference/{$employee->id}", self::DISK);

        $employee->update([
            'reference_selfie_path' => $path,
            'reference_status' => RequestStatus::Pending,
            'reference_submitted_at' => now(),
            'reference_reviewed_by' => null,
            'reference_review_comment' => null,
            'reference_reviewed_at' => null,
        ]);

        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }

        return $employee->refresh();
    }

    // ---------- Reference selfie (admin): only employees of own branch ----------

    public function listReference(?RequestStatus $status, Employee $admin): Collection
    {
        return Employee::where('role', Role::Employee->value)
            ->sameBid($admin)
            ->whereNotNull('reference_status')
            ->when($status, fn ($q) => $q->where('reference_status', $status->value))
            ->orderByDesc('reference_submitted_at')->get();
    }

    public function reviewReference(int $id, RequestStatus $status, string $comment, Employee $admin): Employee
    {
        DB::transaction(function () use ($id, $status, $comment, $admin) {
            $employee = Employee::whereKey($id)->sameBid($admin)->lockForUpdate()->first();

            if (! $employee || $employee->role !== Role::Employee || $employee->reference_status === null) {
                throw new ApiException(404, 'Reference selfie not found');
            }
            if ($employee->reference_status !== RequestStatus::Pending) {
                throw new ApiException(409, 'This selfie has already been reviewed.');
            }

            $employee->update([
                'reference_status' => $status,
                'reference_review_comment' => $comment,
                'reference_reviewed_by' => $admin->id,
                'reference_reviewed_at' => now(),
            ]);
        });

        return Employee::findOrFail($id);
    }

    // Admin removes the reference selfie, the employee can send it again
    public function resetReference(int $id, Employee $admin): Employee
    {
        $employee = Employee::whereKey($id)->sameBid($admin)->first();

        if (! $employee || $employee->role !== Role::Employee) {
            throw new ApiException(404, 'Employee not found');
        }
        if ($employee->reference_status === null) {
            throw new ApiException(409, 'This employee has no reference selfie.');
        }

        $old = $employee->reference_selfie_path;

        $employee->update([
            'reference_selfie_path' => null,
            'reference_status' => null,
            'reference_submitted_at' => null,
            'reference_reviewed_by' => null,
            'reference_review_comment' => null,
            'reference_reviewed_at' => null,
        ]);

        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }

        return $employee->refresh();
    }

    // ---------- Attendance selfie ----------

    public function storeAttendance(Employee $employee, UploadedFile $file): string
    {
        return $file->store("selfies/attendance/{$employee->id}", self::DISK);
    }

    public function delete(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    // The AttendanceRecord scope (ScopedToBranch) shows an admin only their own branch's data
    public function listAttendance(string $date, ?SelfieReview $status): Collection
    {
        return AttendanceRecord::with('employee')
            ->where('action', AttendanceAction::SignIn->value)
            ->where('work_date', $date)
            ->when($status, fn ($q) => $q->where('review_status', $status->value))
            ->orderBy('recorded_at')->get();
    }

    public function reviewAttendance(int $id, SelfieReview $status, string $comment, Employee $admin): AttendanceRecord
    {
        $record = AttendanceRecord::find($id);

        if (! $record || $record->selfie_path === null) {
            throw new ApiException(404, 'Attendance record not found');
        }

        $record->update([
            'review_status' => $status,
            'review_comment' => $comment,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        return $record->load('employee');
    }
}