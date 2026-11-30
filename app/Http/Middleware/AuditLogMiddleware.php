<?php

namespace App\Http\Middleware;

use App\Services\AuditLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuditLogMiddleware
{
    /** @var array<int, string> */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'otp',
        'code',
        'two_factor_secret',
        'token',
        'access_token',
        'secret',
    ];

    public function __construct(private readonly AuditLogService $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $requestId = (string) Str::uuid();
        $request->headers->set('X-Request-Id', $requestId);
        $startedAt = microtime(true);

        $response = $next($request);

        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $user = $request->user();

            try {
                $this->audit->recordHttpAction([
                    'request_id' => $requestId,
                    'user_id' => $user?->id,
                    'username' => $user?->username ?? $user?->email ?? 'guest',
                    'action' => strtolower($request->method()),
                    'module' => $this->resolveModule($request),
                    'http_method' => $request->method(),
                    'url' => Str::limit($request->fullUrl(), 500, ''),
                    'status_code' => $response->getStatusCode(),
                    'duration_ms' => $durationMs,
                    'new_values' => $this->maskSensitive($request->except(['_token', '_method'])),
                    'ip_address' => $request->ip(),
                    'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                ]);
            } catch (\Throwable) {
                // Không làm gián đoạn response nếu ghi log lỗi (ví dụ chưa migrate)
            }
        }

        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    private function resolveModule(Request $request): string
    {
        $segments = array_values(array_filter(explode('/', trim($request->path(), '/'))));

        return $segments[2] ?? $segments[1] ?? $segments[0] ?? 'system';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function maskSensitive(array $payload): array
    {
        $result = [];
        foreach ($payload as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                $result[$key] = '***REDACTED***';
            } elseif (is_array($value)) {
                $result[$key] = $this->maskSensitive($value);
            } else {
                $result[$key] = is_string($value) ? Str::limit($value, 300) : $value;
            }
        }

        return $result;
    }
}
