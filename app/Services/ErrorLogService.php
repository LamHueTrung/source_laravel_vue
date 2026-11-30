<?php

namespace App\Services;

use App\Models\SystemErrorLog;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class ErrorLogService
{
    private const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'current_password', 'new_password',
        'otp', 'code', 'two_factor_secret', 'token', 'secret',
    ];

    public function handleApiException(Throwable $e, Request $request): JsonResponse
    {
        $isEn = app()->getLocale() === 'en';

        if ($e instanceof ValidationException) {
            $errors = $e->errors();
            $firstMessage = collect($errors)->flatten()->first();

            return ApiResponse::error(
                is_string($firstMessage) && $firstMessage !== ''
                    ? $firstMessage
                    : ($isEn ? 'The given data was invalid.' : 'Dữ liệu đầu vào không hợp lệ.'),
                422,
                'ERR_VALIDATION',
                $errors
            );
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponse::error(
                $isEn ? 'Unauthenticated. Please sign in.' : 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn.',
                401,
                'ERR_UNAUTHENTICATED'
            );
        }

        if ($e instanceof AuthorizationException) {
            return ApiResponse::error(
                $isEn ? 'You do not have permission to perform this action.' : 'Bạn không có quyền thực hiện thao tác này.',
                403,
                'ERR_FORBIDDEN'
            );
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return ApiResponse::error(
                $isEn ? 'Requested resource or endpoint not found.' : 'Không tìm thấy đường dẫn hoặc dữ liệu yêu cầu.',
                404,
                'ERR_NOT_FOUND'
            );
        }

        if ($e instanceof TooManyRequestsHttpException) {
            return ApiResponse::error(
                $isEn ? 'Too many requests. Please try again later.' : 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.',
                429,
                'ERR_RATE_LIMITED'
            );
        }

        // Các lỗi hệ thống (QueryException, 500, HttpException...) -> ghi chi tiết vào DB + trả trace_id thân thiện
        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
        $code = $e instanceof QueryException ? 'ERR_DATABASE' : 'ERR_INTERNAL';
        $traceId = 'ERR-'.date('Ymd').'-'.strtoupper(Str::random(6));

        $this->persistError($e, $request, $traceId, $code, $status);

        $friendlyMessage = $isEn
            ? "A system error occurred. Please provide code {$traceId} to the administrator."
            : "Hệ thống gặp sự cố xử lý dữ liệu. Vui lòng gửi mã {$traceId} cho quản trị viên.";

        return ApiResponse::error($friendlyMessage, $status, $code, null, $traceId);
    }

    private function persistError(Throwable $e, Request $request, string $traceId, string $code, int $status): void
    {
        try {
            SystemErrorLog::query()->create([
                'trace_id' => $traceId,
                'error_code' => $code,
                'http_status' => $status,
                'exception_class' => $e::class,
                'message' => Str::limit($e->getMessage(), 2000),
                'file' => Str::limit($e->getFile(), 500, ''),
                'line' => $e->getLine(),
                'stack_trace' => Str::limit($e->getTraceAsString(), 15000),
                'http_method' => $request->method(),
                'url' => Str::limit($request->fullUrl(), 500, ''),
                'request_payload' => $this->maskSensitive($request->except(['_token', '_method'])),
                'user_id' => $request->user()?->id,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                'status' => 'new',
            ]);
        } catch (Throwable) {
            // Không để lỗi ghi log làm crash response
        }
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
