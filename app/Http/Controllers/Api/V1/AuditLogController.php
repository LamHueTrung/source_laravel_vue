<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __construct(private readonly AuditLogService $auditService) {}

    public function index(Request $request): JsonResponse
    {
        $logs = $this->auditService->paginate(
            $request->only(['module', 'action', 'username', 'ip_address', 'from_date', 'to_date']),
            (int) $request->query('per_page', 20)
        );

        return response()->json($logs);
    }

    public function show(AuditLog $auditLog): JsonResponse
    {
        return response()->json(['data' => $auditLog]);
    }
}
