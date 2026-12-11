<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\SelfieReview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AdminAttendanceFilterRequest;
use App\Http\Requests\Api\AttendanceReviewRequest;
use App\Http\Resources\AdminAttendanceResource;
use App\Services\SelfieService;
use App\Support\WorkDate;
use Illuminate\Http\JsonResponse;

class AttendanceReviewController extends Controller
{
    public function __construct(private readonly SelfieService $selfies)
    {
    }

    public function index(AdminAttendanceFilterRequest $request): JsonResponse
    {
        $date = $request->validated('date') ?? WorkDate::today();

        $rows = $this->selfies->listAttendance($date, $request->enum('status', SelfieReview::class));

        return response()->json([
            'date' => $date,
            'records' => AdminAttendanceResource::collection($rows),
        ]);
    }

    public function review(AttendanceReviewRequest $request, int $id): JsonResponse
    {
        $record = $this->selfies->reviewAttendance(
            $id,
            SelfieReview::from($request->validated('status')),
            (string) ($request->validated('comment') ?? ''),
            $request->user(),
        );

        return response()->json(['record' => AdminAttendanceResource::make($record)]);
    }
}