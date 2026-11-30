<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        string $code = 'OK',
        ?array $meta = null
    ): JsonResponse {
        $payload = [
            'success' => true,
            'status' => $status,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    public static function error(
        string $message,
        int $status = 400,
        string $code = 'ERR_BAD_REQUEST',
        mixed $errors = null,
        ?string $traceId = null
    ): JsonResponse {
        $payload = [
            'success' => false,
            'status' => $status,
            'code' => $code,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }
        if ($traceId !== null) {
            $payload['trace_id'] = $traceId;
        }

        return response()->json($payload, $status);
    }
}
