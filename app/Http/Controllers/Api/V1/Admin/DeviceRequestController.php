<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ReviewRequest;
use App\Http\Requests\Api\StatusFilterRequest;
use App\Http\Resources\DeviceRequestResource;
use App\Services\DeviceService;
use Illuminate\Http\JsonResponse;

class DeviceRequestController extends Controller
{
    public function __construct(private readonly DeviceService $devices)
    {
    }

    public function index(StatusFilterRequest $request): JsonResponse
    {
        $rows = $this->devices->listRequests($request->enum('status', RequestStatus::class));

        return response()->json(['requests' => DeviceRequestResource::collection($rows)]);
    }

    public function review(ReviewRequest $request, int $id): JsonResponse
    {
        $row = $this->devices->review(
            $id,
            RequestStatus::from($request->validated('status')),
            (string) ($request->validated('comment') ?? ''),
            $request->user(),
        );

        return response()->json(['request' => DeviceRequestResource::make($row)]);
    }
}