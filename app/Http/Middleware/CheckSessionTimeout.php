<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CheckSessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $timeoutMinutes = (int) config('security.session_idle_timeout_minutes', 60);
        if ($timeoutMinutes <= 0) {
            return $next($request);
        }

        $token = method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        $cacheKey = 'session:last_activity:'.($token?->id ?? $sessionId ?? 'u_'.$user->id);
        $lastActivity = Cache::get($cacheKey);

        if (is_numeric($lastActivity) && (time() - (int) $lastActivity) >= ($timeoutMinutes * 60)) {
            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'status' => 401,
                'code' => 'SESSION_TIMEOUT',
                'message' => app()->getLocale() === 'en'
                    ? 'Session expired due to inactivity. Please sign in again.'
                    : 'Phiên làm việc đã hết hạn do không hoạt động. Vui lòng đăng nhập lại.',
            ], 401);
        }

        Cache::put($cacheKey, time(), now()->addMinutes($timeoutMinutes + 5));

        return $next($request);
    }
}
