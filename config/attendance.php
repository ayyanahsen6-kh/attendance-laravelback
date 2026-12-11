<?php

return [
    'timezone' => env('ATTENDANCE_TIMEZONE', 'Asia/Karachi'),
     
        // Read by the seeder. Never call env() outside config files: it returns null after `config:cache`.
    'admin_password' => env('ADMIN_PASSWORD'),

    'geofence' => [
        'enabled' => (bool) env('ATTENDANCE_GEOFENCE_ENABLED', true),
        'latitude' => env('OFFICE_LATITUDE'),
        'longitude' => env('OFFICE_LONGITUDE'),
        'radius' => (int) env('OFFICE_RADIUS_METERS', 100),
        'max_accuracy' => (int) env('ATTENDANCE_MAX_GPS_ACCURACY', 100),
    ],
];