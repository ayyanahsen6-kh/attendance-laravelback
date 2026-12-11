<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreLeaveRequest;
use App\Http\Resources\LeaveResource;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leaves)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(['leaves' => LeaveResource::collection($this->leaves->listFor($request->user()))]);
    }

    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $leave = $this->leaves->create($request->user(), $request->validated('date'), $request->validated('reason'));

        return response()->json(['leave' => LeaveResource::make($leave)], 201);
    }
}