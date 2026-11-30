<?php

namespace App\Http\Middleware;

use App\Services\SecurityGuardService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RejectUnsafeInput
{
    /**
     * Các pattern tấn công phổ biến (XSS, SQLi cơ bản, Path Traversal, Null-byte).
     *
     * @var array<int, string>
     */
    private const UNSAFE_PATTERNS = [
        '/<\s*script\b[^>]*>/i',
        '/javascript\s*:/i',
        '/\bon(error|load|click|mouseover|focus)\s*=/i',
        '/\x00/',
        '/(\.\.\/|\.\.\\\\){2,}/',
        '/\bunion\s+all?\s+select\b/i',
    ];

    /**
     * Các trường được phép chứa XML/template hợp lệ (không kiểm tra XSS HTML).
     *
     * @var array<int, string>
     */
    private const SKIP_KEYS = [
        'xml_template',
        'sample_xml',
        'mapping_rules',
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
    ];

    public function __construct(private readonly SecurityGuardService $guard) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            $unsafeField = $this->findUnsafeInput($request->all());
            if ($unsafeField !== null) {
                $this->guard->recordViolation((string) $request->ip(), "Unsafe input detected in field: {$unsafeField}");

                return response()->json([
                    'message' => app()->getLocale() === 'en'
                        ? 'Unsafe input payload detected and rejected.'
                        : 'Phát hiện dữ liệu đầu vào không an toàn, yêu cầu đã bị từ chối.',
                    'field' => $unsafeField,
                ], 422);
            }
        }

        return $next($request);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findUnsafeInput(array $data, string $prefix = ''): ?string
    {
        foreach ($data as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (in_array((string) $key, self::SKIP_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $found = $this->findUnsafeInput($value, $path);
                if ($found !== null) {
                    return $found;
                }
            } elseif (is_string($value) && $value !== '') {
                foreach (self::UNSAFE_PATTERNS as $pattern) {
                    if (preg_match($pattern, $value) === 1) {
                        return $path;
                    }
                }
            }
        }

        return null;
    }
}
