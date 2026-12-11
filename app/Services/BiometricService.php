<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\BiometricToken;
use App\Models\Employee;

class BiometricService
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function enable(Employee $employee, string $deviceId): string
    {
        if ($employee->role !== Role::Employee) {
            throw new ApiException(400, 'Fingerprint login is only for employee accounts.');
        }

        $token = bin2hex(random_bytes(32)); // 64 characters, only the hash is saved

        BiometricToken::updateOrCreate(
            ['employee_id' => $employee->id],
            ['token_hash' => hash('sha256', $token), 'device_id' => $deviceId, 'created_at' => now(), 'last_used_at' => null]
        );

        return $token;
    }

    /** @return array{0: string, 1: Employee} */
    public function login(string $token, ?string $phoneId): array
    {
        $invalid = fn () => new ApiException(401, 'Fingerprint login is no longer valid. Please sign in with your password.');

        $record = BiometricToken::where('token_hash', hash('sha256', $token))->first();
        if (!$record || $record->device_id !== $phoneId) {
            throw $invalid();
        }

        $employee = Employee::find($record->employee_id);
        if (!$employee || !$employee->is_active || $employee->role !== Role::Employee || $employee->device_id !== $phoneId) {
            throw $invalid();
        }

        $record->update(['last_used_at' => now()]);

        return [$this->auth->issueToken($employee, $phoneId), $employee];
    }

    public function disable(Employee $employee): void
    {
        BiometricToken::where('employee_id', $employee->id)->delete();
    }
}