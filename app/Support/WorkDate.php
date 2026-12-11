<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class WorkDate
{
    // "Today" is always the date in the configured timezone (Pakistan)
    public static function today(): string
    {
        return CarbonImmutable::now(config('attendance.timezone'))->toDateString();
    }
}