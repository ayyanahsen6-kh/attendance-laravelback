<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BiometricLoginRequest;
use App\Http\Resources\EmployeeResource;
use App\Services\BiometricService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BiometricController extends Controller
{
    public function __construct(private readonly BiometricService $biometric)
    {
    }

    public function enable(Request $request): JsonResponse
    {
        $token = $this->biometric->enable($request->user(), (string) $request->header('x-device-id'));

        return response()->json(['biometricToken' => $token], 201);
    }

    public function login(BiometricLoginRequest $request): JsonResponse
    {
        [$token, $employee] = $this->biometric->login(
            $request->validated('biometricToken'),
            $request->header('x-device-id'),
        );

        return response()->json(['token' => $token, 'employee' => EmployeeResource::make($employee)]);
    }

    public function disable(Request $request): JsonResponse
    {
        $this->biometric->disable($request->user());

        return response()->json(['success' => true]);
    }
}