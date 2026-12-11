<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\EmployeeResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        [$token, $employee] = $this->auth->login(
            $request->validated('username'),
            $request->validated('password'),
            $request->header('x-device-id'),
        );

        return response()->json(['token' => $token, 'employee' => EmployeeResource::make($employee)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['success' => true]);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->auth->changePassword(
            $request->user(),
            $request->validated('currentPassword'),
            $request->validated('newPassword'),
            $request->user()->currentAccessToken()?->id,
        );

        return response()->json(['success' => true]);
    }

//When the app is opened again, it checks that the saved token is still valid
    public function me(Request $request): JsonResponse
    {
        $employee = $request->user();

        if ($employee->device_id !== null && $employee->device_id !== $request->header('x-device-id')) {
            throw new ApiException(403, 'This account is registered to another device.');
        }

        return response()->json(['employee' => EmployeeResource::make($employee)]);
    }
}