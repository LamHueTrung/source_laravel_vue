<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MediaFile;
use App\Models\SecurityLoginLog;
use App\Services\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

class SecurityController extends Controller
{
    public function __construct(
        private readonly SecureUploadService $uploadService
    ) {}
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

    public function supabaseStatus(): JsonResponse
    {
        $quota = $this->uploadService->getStorageQuotaSummary();
        $host = (string) config('database.connections.supabase_gis.host', '');
        $configured = $host !== '' && $host !== '127.0.0.1';

        $dbStatus = [
            'configured' => $configured,
            'connected' => false,
            'host' => $configured ? $host : null,
            'postgis_enabled' => false,
            'postgis_version' => null,
            'message' => $configured ? '' : 'Chưa cấu hình SUPABASE_DB_HOST trong .env',
        ];

        if ($configured) {
            try {
                $conn = DB::connection('supabase_gis');
                $conn->selectOne('SELECT 1');
                $dbStatus['connected'] = true;
                $dbStatus['message'] = 'Kết nối Supabase PostgreSQL thành công';

                $postgis = $conn->selectOne("SELECT extversion FROM pg_extension WHERE extname = 'postgis'");
                if ($postgis) {
                    $dbStatus['postgis_enabled'] = true;
                    $dbStatus['postgis_version'] = $postgis->extversion;
                }
            } catch (Throwable $e) {
                $dbStatus['message'] = $e->getMessage();
            }
        }

        return response()->json([
            'data' => [
                'quota' => $quota,
                'database' => $dbStatus,
                'app_env' => app()->environment(),
            ],
        ]);
    }

    public function supabaseLogs(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 5), 100);
        $category = trim((string) $request->query('category', ''));
        $visibility = trim((string) $request->query('visibility', ''));
        $search = trim((string) $request->query('search', ''));

        $logs = MediaFile::query()
            ->select([
                'id', 'uuid', 'disk', 'path', 'original_name',
                'mime_type', 'extension', 'size_bytes',
                'category', 'visibility', 'module_code', 'uploaded_by', 'created_at',
            ])
            ->with(['uploader:id,name,email'])
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($visibility !== '', fn ($q) => $q->where('visibility', $visibility))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('original_name', 'like', "%{$search}%")
                ->orWhere('path', 'like', "%{$search}%")
                ->orWhere('module_code', 'like', "%{$search}%")))
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($logs);
    }

    public function deleteSupabaseMedia(string $uuid): JsonResponse
    {
        $media = MediaFile::query()
            ->select(['id', 'uuid', 'disk', 'path'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $this->uploadService->deleteMedia($media);

        return response()->json([
            'message' => 'Đã xóa tập tin và giải phóng dung lượng.',
            'data' => $this->uploadService->getStorageQuotaSummary(),
        ]);
    }

    public function cleanupSupabaseTemp(): JsonResponse
    {
        Artisan::call('media:cleanup-temp');
        $output = trim(Artisan::output());

        return response()->json([
            'message' => $output !== '' ? $output : 'Đã dọn thư mục tạm temp/.',
        ]);
    }
}
