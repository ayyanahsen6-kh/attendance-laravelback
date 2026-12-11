<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Branch;

class GeofenceService
{
    private const EARTH_RADIUS_METERS = 6371000;

    /**
     * Throws ApiException if the given position is not inside the office area.
     * The office location comes from the employee's branch; if there is no branch, the one from .env is used
     */
    public function assertInsideOffice(
        float $latitude,
        float $longitude,
        ?float $accuracy = null,
        ?Branch $branch = null,
    ): void {
        $cfg = config('attendance.geofence');

        if (! $cfg['enabled']) {
            return;
        }

        $officeLat = $branch?->latitude ?? $cfg['latitude'];
        $officeLng = $branch?->longitude ?? $cfg['longitude'];
        $radius = $branch?->radius_meters ?? $cfg['radius'];

        if ($officeLat === null || $officeLng === null || $officeLat === '' || $officeLng === '') {
            // Fail closed: without an office location, nobody is treated as inside
            throw new ApiException(503, 'Office location is not set up yet. Please contact your administrator.');
        }

        // A very rough GPS reading could be hundreds of meters off, so it is not trusted
        if ($accuracy !== null && $accuracy > $cfg['max_accuracy']) {
            throw new ApiException(403, 'Your GPS signal is weak. Please move to an open area and try again.');
        }

        $distance = $this->distanceMeters($latitude, $longitude, (float) $officeLat, (float) $officeLng);

        if ($distance > $radius) {
            throw new ApiException(
                403,
                sprintf('You are outside the office area (about %d m away). Attendance can only be recorded inside the office.', round($distance))
            );
        }
    }

    /** Haversine distance between two GPS points, in meters. */
    public function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_METERS * asin(min(1, sqrt($a)));
    }
}