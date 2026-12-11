<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AttendanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MarkAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance)
    {
    }

    public function today(Request $request): JsonResponse
    {
        return response()->json([
            'records' => AttendanceResource::collection($this->attendance->today($request->user())),
        ]);
    }

    public function store(MarkAttendanceRequest $request): JsonResponse
    {
        $record = $this->attendance->mark(
            $request->user(),
            AttendanceAction::from($request->validated('action')),
            (float) $request->validated('latitude'),
            (float) $request->validated('longitude'),
            $request->validated('accuracy') !== null ? (float) $request->validated('accuracy') : null,
                    $request->file('selfie'),
                    );
        

        return response()->json(['record' => AttendanceResource::make($record)], 201);
    }
}