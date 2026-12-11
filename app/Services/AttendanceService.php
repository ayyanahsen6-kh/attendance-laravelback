<?php

namespace App\Services;

use App\Enums\AttendanceAction;
use App\Enums\RequestStatus;
use App\Enums\SelfieReview;
use App\Exceptions\ApiException;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Support\WorkDate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class AttendanceService
{
    public function __construct(
        private readonly GeofenceService $geofence,
        private readonly SelfieService $selfies,
    ) {
    }

    private const ALLOWED = [
        'NOT_SIGNED_IN' => ['SIGN_IN'],
        'SIGNED_IN' => ['SIGN_OUT', 'BREAK_START'],
        'ON_BREAK' => ['BREAK_END'],
        'SIGNED_OUT' => [],
    ];

    public function today(Employee $employee): Collection
    {
        return AttendanceRecord::where('employee_id', $employee->id)
            ->where('work_date', WorkDate::today())
            ->orderBy('recorded_at')->orderBy('id')->get();
    }

    public function mark(
        Employee $employee,
        AttendanceAction $action,
        float $latitude,
        float $longitude,
        ?float $accuracy = null,
        ?UploadedFile $selfie = null,
    ): AttendanceRecord {
        //  1) Every action must happen inside the office of the employee's own branch
        $employee->loadMissing('branch');
        $this->geofence->assertInsideOffice($latitude, $longitude, $accuracy, $employee->branch);

        // 2) SIGN_IN needs both an approved reference selfie and today's selfie
        if ($action === AttendanceAction::SignIn) {
            if ($employee->reference_status !== RequestStatus::Approved) {
                throw new ApiException(403, 'Your reference selfie is not approved yet. Please wait for your administrator.');
            }
            if ($selfie === null) {
                throw new ApiException(400, 'A selfie is required to sign in.');
            }
        }

        $selfiePath = null;

        try {
            return DB::transaction(function () use ($employee, $action, $latitude, $longitude, $selfie, &$selfiePath) {
                // Employee row lock: two quick taps are handled one after the other
                Employee::whereKey($employee->id)->lockForUpdate()->first();

                $status = $this->statusOf($this->today($employee)->last());

                if (! in_array($action->value, self::ALLOWED[$status], true)) {
                    throw new ApiException(409, 'This action is not allowed right now.');
                }

                if ($action === AttendanceAction::SignIn) {
                    $selfiePath = $this->selfies->storeAttendance($employee, $selfie);
                }

                //The server sets the time and date, not the phone
                return AttendanceRecord::create([
                    'employee_id' => $employee->id,
                    'action' => $action,
                    'work_date' => WorkDate::today(),
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'selfie_path' => $selfiePath,
                    'review_status' => $selfiePath ? SelfieReview::Pending : null,
                ]);
            });
        } catch (Throwable $e) {
            //  If the record was not created, the selfie file must not stay either
            if ($selfiePath) {
                $this->selfies->delete($selfiePath);
            }
            throw $e;
        }
    }

    private function statusOf(?AttendanceRecord $last): string
    {
        return match ($last?->action) {
            AttendanceAction::SignIn, AttendanceAction::BreakEnd => 'SIGNED_IN',
            AttendanceAction::BreakStart => 'ON_BREAK',
            AttendanceAction::SignOut => 'SIGNED_OUT',
            default => 'NOT_SIGNED_IN',
        };
    }
}