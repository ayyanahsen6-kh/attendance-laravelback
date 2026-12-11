<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeviceChangeRequest;
use App\Http\Requests\Api\ValidateDeviceRequest;
use App\Http\Resources\DeviceRequestResource;
use App\Http\Resources\EmployeeResource;
use App\Services\DeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function __construct(private readonly DeviceService $devices)
    {
    }

    public function validateDevice(ValidateDeviceRequest $request): JsonResponse
    {
        $employee = $this->devices->register(
            $request->user(),
            $request->validated('deviceId'),
            $request->validated('bid') !== null ? (int) $request->validated('bid') : null,
        );

        return response()->json(['employee' => EmployeeResource::make($employee)]);
    }

    public function requestChange(DeviceChangeRequest $request): JsonResponse
    {
        [$deviceRequest, $created] = $this->devices->requestChange(
            $request->user(),
            $request->validated('deviceId'),
            $request->validated('reason') ?? '',
        );

        return response()->json(['request' => DeviceRequestResource::make($deviceRequest)], $created ? 201 : 200);
    }

    public function myRequest(Request $request): JsonResponse
    {
        $row = $this->devices->latestRequestOf($request->user());

        return response()->json(['request' => $row ? DeviceRequestResource::make($row) : null]);
    }
}