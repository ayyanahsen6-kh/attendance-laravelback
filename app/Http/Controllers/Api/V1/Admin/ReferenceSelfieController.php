<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ReviewRequest;
use App\Http\Requests\Api\StatusFilterRequest;
use App\Http\Resources\ReferenceSelfieResource;
use App\Services\SelfieService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferenceSelfieController extends Controller
{
    public function __construct(private readonly SelfieService $selfies)
    {
    }

    public function index(StatusFilterRequest $request): JsonResponse
    {
        $rows = $this->selfies->listReference(
            $request->enum('status', RequestStatus::class),
            $request->user(),
        );

        return response()->json(['selfies' => ReferenceSelfieResource::collection($rows)]);
    }

    public function review(ReviewRequest $request, int $id): JsonResponse
    {
        $employee = $this->selfies->reviewReference(
            $id,
            RequestStatus::from($request->validated('status')),
            (string) ($request->validated('comment') ?? ''),
            $request->user(),
        );

        return response()->json(['selfie' => ReferenceSelfieResource::make($employee)]);
    }

    public function reset(Request $request, int $id): JsonResponse
    {
        $this->selfies->resetReference($id, $request->user());

        return response()->json(['message' => 'Reference selfie removed. The employee can send a new one.']);
    }
}