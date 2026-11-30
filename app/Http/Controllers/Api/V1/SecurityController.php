<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SecurityLoginLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function overview(): JsonResponse
    {
        return $this->summary();
    }

    public function summary(): JsonResponse
    {
        $since = now()->subDays(7);

        return response()->json([
            'data' => [
                'audit_logs_7d' => AuditLog::query()->where('created_at', '>=', $since)->count(),
                'login_success_7d' => SecurityLoginLog::query()->where('created_at', '>=', $since)->where('status', 'success')->count(),
                'login_failed_7d' => SecurityLoginLog::query()->where('created_at', '>=', $since)->where('status', 'failed')->count(),
                'login_locked_7d' => SecurityLoginLog::query()->where('created_at', '>=', $since)->where('status', 'locked')->count(),
            ],
        ]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 5), 100);
        $module = trim((string) $request->query('module', ''));
        $search = trim((string) $request->query('search', ''));

        $logs = AuditLog::query()
            ->select([
                'id', 'username', 'action', 'module',
                'target_type', 'target_id', 'old_values', 'new_values',
                'ip_address', 'user_agent', 'created_at',
            ])
            ->when($module !== '', fn ($q) => $q->where('module', $module))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('username', 'like', "%{$search}%")
                ->orWhere('action', 'like', "%{$search}%")
                ->orWhere('ip_address', 'like', "%{$search}%")))
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($logs);
    }

    public function loginLogs(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 5), 100);
        $status = trim((string) $request->query('status', ''));

        $logs = SecurityLoginLog::query()
            ->select([
                'id',
                'email as username',
                'email',
                'status',
                'ip_address',
                'reason as failure_reason',
                'reason',
                'created_at',
            ])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($logs);
    }
}
