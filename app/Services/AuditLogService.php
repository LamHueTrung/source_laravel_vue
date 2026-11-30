<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\SecurityLoginLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class AuditLogService
{
    public function recordLogin(
        Request $request,
        string $login,
        string $status,
        ?int $userId = null,
        ?string $reason = null
    ): void {
        SecurityLoginLog::query()->create([
            'user_id' => $userId,
            'email' => $login,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'status' => $status,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        Request $request,
        string $action,
        string $module,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $this->log($module, $action, $targetType, $targetId, $oldValues, $newValues, $request);
    }
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $module,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null
    ): void {
        $req = $request ?? request();
        $user = $req->user();

        AuditLog::query()->create([
            'request_id' => $req->header('X-Request-Id'),
            'user_id' => $user?->id,
            'username' => $user?->username ?? $user?->email ?? 'system',
            'module' => $module,
            'action' => $action,
            'http_method' => $req->method(),
            'url' => substr($req->fullUrl(), 0, 500),
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req->ip(),
            'user_agent' => substr((string) $req->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordHttpAction(array $data): void
    {
        AuditLog::query()->create(array_merge($data, [
            'created_at' => now(),
        ]));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = AuditLog::query()
            ->select([
                'id', 'request_id', 'user_id', 'username', 'module', 'action',
                'http_method', 'url', 'status_code', 'duration_ms',
                'target_type', 'target_id', 'old_values', 'new_values',
                'ip_address', 'user_agent', 'created_at',
            ])
            ->orderByDesc('id');

        if (! empty($filters['module'])) {
            $query->where('module', $filters['module']);
        }
        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }
        if (! empty($filters['username'])) {
            $query->where('username', 'like', '%'.$filters['username'].'%');
        }
        if (! empty($filters['ip_address'])) {
            $query->where('ip_address', 'like', '%'.$filters['ip_address'].'%');
        }
        if (! empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        return $query->paginate(min(max($perPage, 10), 100));
    }
}
