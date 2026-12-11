<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function reference(int $id): StreamedResponse
    {
        return $this->serve(Employee::whereKey($id)->value('reference_selfie_path'));
    }

    public function attendance(int $id): StreamedResponse
    {
        return $this->serve(AttendanceRecord::whereKey($id)->value('selfie_path'));
    }

    private function serve(?string $path): StreamedResponse
    {
        $disk = Storage::disk('local');

        if (! $path || ! $disk->exists($path)) {
            throw new ApiException(404, 'File not found');
        }

                return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}