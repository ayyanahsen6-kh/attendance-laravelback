<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Services\DeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function __construct(private readonly DeviceService $devices)
    {
    }

    // The admin removes the device directly (for example, the phone was lost)
    public function resetDevice(Request $request, int $id): JsonResponse
    {
        $employee = $this->devices->reset($id, $request->user());

        return response()->json(['employee' => EmployeeResource::make($employee)]);
    }
}