<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Employee;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(private readonly DeviceService $devices)
    {
    }

    public function login(string $username, string $password, ?string $phoneId): array
    {
        $employee = Employee::where('username', $username)->first();

        // Same message for a wrong username and a wrong password
                // Unknown username: do the same slow hashing work, so response time does not reveal which usernames exist
        if (!$employee) {
            Hash::make($password);
            throw new ApiException(401, 'Username or password is incorrect');
        }
        if (!Hash::check($password, $employee->password)) {
            throw new ApiException(401, 'Username or password is incorrect');
        }
        if (!$employee->is_active) {
            throw new ApiException(403, 'Your account has been disabled. Please contact your administrator.');
        }
        if ($employee->role === Role::Employee && $phoneId && $this->devices->isUsedByOther($phoneId, $employee->id)) {
            throw new ApiException(403, 'This phone is registered to another employee. Please use your own phone, or contact your administrator.');
        }

        return [$this->issueToken($employee, $phoneId), $employee];
    }

        // Change password: needs the current password; every other login (other phones) is signed out
    public function changePassword(Employee $employee, string $current, string $new, ?int $keepTokenId): void
    {
        if (! Hash::check($current, $employee->password)) {
            throw new ApiException(400, 'Current password is incorrect');
        }

        $employee->update(['password' => $new]);

        $employee->tokens()
            ->when($keepTokenId, fn ($q) => $q->where('id', '!=', $keepTokenId))
            ->delete();
    }

    // An old token for the same phone is replaced, so tokens do not pile up
    public function issueToken(Employee $employee, ?string $phoneId): string
    {
        $name = $phoneId ? 'device:'.$phoneId : 'mobile';
        $employee->tokens()->where('name', $name)->delete();

        return $employee->createToken($name)->plainTextToken;
    }
}