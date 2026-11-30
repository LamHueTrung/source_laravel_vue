<?php

namespace App\Http\Middleware;

use App\Services\SecurityGuardService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityGuardMiddleware
{
    public function __construct(private readonly SecurityGuardService $guard) {}

    public function handle(Request $request, Closure $next): Response
    {
        $ip = (string) $request->ip();

        if ($this->guard->isIpBlocked($ip)) {
            return response()->json([
                'message' => app()->getLocale() === 'en'
                    ? 'Your IP address is temporarily blocked due to suspicious activity.'
                    : 'Địa chỉ IP của bạn đang bị tạm khóa do phát hiện hoạt động bất thường.',
                'code' => 'IP_BLOCKED',
            ], 429);
        }

        return $next($request);
    }
}
