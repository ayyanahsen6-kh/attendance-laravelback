<?php
use App\Http\Controllers\Api\V1\Admin\AttendanceReviewController;
use App\Http\Controllers\Api\V1\Admin\ReferenceSelfieController as AdminReferenceSelfieController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\ReferenceSelfieController;
use App\Http\Controllers\Api\V1\Admin\DeviceRequestController;
use App\Http\Controllers\Api\V1\Admin\EmployeeController;
use App\Http\Controllers\Api\V1\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BiometricController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\LeaveController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Health (for monitoring / Docker)
Route::get('health', fn () => response()->json(['status' => 'ok', 'time' => now()->toIso8601String()]));
Route::get('health/db', function () {
    try {
        DB::select('SELECT 1');

        return response()->json(['status' => 'ok', 'database' => 'connected']);
    } catch (Throwable) {
        return response()->json(['status' => 'error', 'database' => 'not connected'], 503);
    }
});

Route::prefix('v1')->group(function () {

    //    Auth 
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
        Route::post('biometric/login', [BiometricController::class, 'login'])->middleware('throttle:biometric');

        Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
                        Route::post('change-password', [AuthController::class, 'changePassword'])->middleware('throttle:change-password');
            Route::delete('biometric', [BiometricController::class, 'disable']);

            // These run on the new phone, so there is no 'device' middleware
            Route::post('validate-device', [DeviceController::class, 'validateDevice']);
            Route::post('device-change-request', [DeviceController::class, 'requestChange']);
            Route::get('device-change-request', [DeviceController::class, 'myRequest']);

            Route::post('biometric/enable', [BiometricController::class, 'enable'])->middleware('device');
                        Route::post('reference-selfie', [ReferenceSelfieController::class, 'store'])->middleware('device');
            });
    });

    //  Employee (login + registered phone) 
    Route::middleware(['auth:sanctum', 'active', 'device', 'throttle:api'])->group(function () {
        Route::get('attendance/today', [AttendanceController::class, 'today']);
        Route::post('attendance', [AttendanceController::class, 'store']);

        Route::get('leaves', [LeaveController::class, 'index']);
        Route::post('leaves', [LeaveController::class, 'store']);
    });

    //   Admin (no device verification needed) 
    Route::middleware(['auth:sanctum', 'active', 'admin', 'throttle:api'])->prefix('admin')->group(function () {
        Route::get('leaves', [AdminLeaveController::class, 'index']);
        Route::get('leaves/{id}', [AdminLeaveController::class, 'show'])->whereNumber('id');
        Route::patch('leaves/{id}/review', [AdminLeaveController::class, 'review'])->whereNumber('id');

        Route::get('device-requests', [DeviceRequestController::class, 'index']);
        Route::patch('device-requests/{id}/review', [DeviceRequestController::class, 'review'])->whereNumber('id');

        Route::post('employees/{id}/reset-device', [EmployeeController::class, 'resetDevice'])->whereNumber('id');
                Route::get('reference-selfies', [AdminReferenceSelfieController::class, 'index']);
        Route::patch('reference-selfies/{id}/review', [AdminReferenceSelfieController::class, 'review'])->whereNumber('id');
        Route::post('employees/{id}/reset-reference-selfie', [AdminReferenceSelfieController::class, 'reset'])->whereNumber('id');

        Route::get('attendance', [AttendanceReviewController::class, 'index']);
        Route::patch('attendance/{id}/review', [AttendanceReviewController::class, 'review'])->whereNumber('id');
        });
            // Selfie files: only open through a signed (time-limited) link 
    Route::middleware('signed')->prefix('files')->group(function () {
        Route::get('reference/{id}', [FileController::class, 'reference'])->name('files.reference')->whereNumber('id');
        Route::get('attendance/{id}', [FileController::class, 'attendance'])->name('files.attendance')->whereNumber('id');
    });
});