<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidatedDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $employee = $request->user();

        if ($employee->device_id === null) {
            throw new ApiException(403, 'Please verify your device first.');
        }
        if ($employee->device_id !== $request->header('x-device-id')) {
            throw new ApiException(403, 'This account is registered to another device. Please contact your administrator.');
        }

        return $next($request);
    }
}