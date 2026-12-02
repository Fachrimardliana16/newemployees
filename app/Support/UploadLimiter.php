<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class UploadLimiter
{
    public static function allow(string $scope, int $maxAttempts = 20, int $decaySeconds = 3600): bool
    {
        $key = 'panel-upload:'.(Auth::id() ?? 'guest').':'.$scope;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return false;
        }

        RateLimiter::hit($key, $decaySeconds);

        return true;
    }
}
