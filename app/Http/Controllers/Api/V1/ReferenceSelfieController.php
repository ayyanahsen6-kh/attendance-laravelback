<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ReferenceSelfieRequest;
use App\Http\Resources\EmployeeResource;
use App\Services\SelfieService;
use Illuminate\Http\JsonResponse;

class ReferenceSelfieController extends Controller
{
    public function __construct(private readonly SelfieService $selfies)
    {
    }

    public function store(ReferenceSelfieRequest $request): JsonResponse
    {
        $employee = $this->selfies->storeReference($request->user(), $request->file('selfie'));

        return response()->json(['employee' => EmployeeResource::make($employee)], 201);
    }
}