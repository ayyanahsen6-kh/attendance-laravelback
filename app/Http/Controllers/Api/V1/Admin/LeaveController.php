<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ReviewRequest;
use App\Http\Requests\Api\StatusFilterRequest;
use App\Http\Resources\LeaveResource;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leaves)
    {
    }

    public function index(StatusFilterRequest $request): JsonResponse
    {
        $rows = $this->leaves->listAll($request->enum('status', RequestStatus::class));

        return response()->json(['leaves' => LeaveResource::collection($rows)]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['leave' => LeaveResource::make($this->leaves->find($id))]);
    }

    public function review(ReviewRequest $request, int $id): JsonResponse
    {
        $leave = $this->leaves->review(
            $id,
            RequestStatus::from($request->validated('status')),
            (string) ($request->validated('comment') ?? ''),
            $request->user(),
        );

        return response()->json(['leave' => LeaveResource::make($leave)]);
    }
}