<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait ScopedToBranch
{
    protected static function bootScopedToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            $user = auth('sanctum')->user();

           // Without a logged-in user (artisan, tinker, signed file link) no filter is applied
            if (! $user) {
                return;
            }

            // An account with no branch sees nothing
            if ($user->bid === null) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereHas('employee', fn ($e) => $e->where('bid', $user->bid));
        });
    }
}