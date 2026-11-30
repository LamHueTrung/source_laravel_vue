<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactorStepUp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->two_factor_enabled) {
            return $next($request);
        }

        $cacheKey = "2fa:step_up:{$user->id}";
        if (! Cache::has($cacheKey)) {
            return response()->json([
                'message' => app()->getLocale() === 'en'
                    ? 'Two-factor step-up verification is required for this sensitive action.'
                    : 'Thao tác nhạy cảm yêu cầu xác thực lại mã 2FA.',
                'code' => 'TWO_FACTOR_STEP_UP_REQUIRED',
            ], 423);
        }

        return $next($request);
    }
}
