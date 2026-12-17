<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\SatelliteAiReleaseSyncService;
use App\Services\SatelliteAiTileService;
use App\Services\VungDuaTileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SatelliteAiController extends Controller
{
    public function __construct(
        private readonly SatelliteAiTileService $tileService,
        private readonly SatelliteAiReleaseSyncService $syncService,
    ) {}

    public function summary(): JsonResponse
    {
        $layers = [];
        foreach (SatelliteAiTileService::SUPPORTED_LAYERS as $key => $meta) {
            if (! Schema::hasTable($key)) {
                $layers[] = [
                    'key' => $key,
                    'label' => $meta['label'],
                    'table_exists' => false,
                    'total_count' => 0,
                    'total_area_ha' => 0,
                    'unsynced_count' => 0,
                ];
                continue;
            }

            $agg = DB::table($key)
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(area_m2), 0) as total_area_m2, SUM(CASE WHEN synced_release_at IS NULL THEN 1 ELSE 0 END) as unsynced_count')
                ->first();

            $layers[] = [
                'key' => $key,
                'label' => $meta['label'],
                'table_exists' => true,
                'total_count' => (int) ($agg->total_count ?? 0),
                'total_area_ha' => round(((float) ($agg->total_area_m2 ?? 0)) / 10000, 2),
                'unsynced_count' => (int) ($agg->unsynced_count ?? 0),
            ];
        }

        $wards = DB::table('province')
            ->select(['ProvinceCode as code', 'ProvinceName as name'])
            ->whereNotNull('ProvinceParent')
            ->whereNotNull('polygon')
            ->orderByRaw("CASE WHEN ProvinceName LIKE '%Tiểu Cần%' THEN 0 WHEN ProvinceName LIKE '%Phong Thạnh%' OR ProvinceName LIKE '%Hùng Ho%' OR ProvinceName LIKE '%Tập Ngãi%' OR ProvinceName LIKE '%Tân Ho%' THEN 1 ELSE 2 END")
            ->orderBy('ProvinceName')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'layers' => $layers,
                'wards' => $wards,
                'detect_status' => Cache::get('satellite_ai_detect_status'),
            ],
        ]);
    }

    public function detect(Request $request): JsonResponse
    {
        $wardCode = trim((string) $request->input('ward_code', ''));
        if ($wardCode === '') {
            return response()->json(['success' => false, 'message' => 'Vui lòng chọn xã cần nhận diện.'], 422);
        }

        $zoom = max(15, min(18, (int) $request->input('zoom', 17)));
        $layers = $request->input('layers', array_keys(SatelliteAiTileService::SUPPORTED_LAYERS));
        if (! is_array($layers) || empty($layers)) {
            $layers = array_keys(SatelliteAiTileService::SUPPORTED_LAYERS);
        }
        $safeLayers = array_values(array_intersect(array_keys(SatelliteAiTileService::SUPPORTED_LAYERS), $layers));
        if (empty($safeLayers)) {
            return response()->json(['success' => false, 'message' => 'Không có lớp đối tượng hợp lệ.'], 422);
        }

        $script = base_path('scripts/satellite_ai/run_detect.py');
        $logFile = storage_path('logs/satellite_ai_detect.log');
        @file_put_contents($logFile, '['.now()->format('H:i:s')."] Bắt đầu chạy nhận diện xã {$wardCode} (zoom {$zoom})...\n");

        $status = [
            'status' => 'running',
            'ward_code' => $wardCode,
            'layers' => $safeLayers,
            'zoom' => $zoom,
            'started_at' => now()->toIso8601String(),
            'cache_cleared' => false,
            'message' => "Đang chạy AI nhận diện cho xã {$wardCode} (zoom {$zoom})...",
        ];
        Cache::put('satellite_ai_detect_status', $status, now()->addHours(2));

        $layersArg = implode(',', $safeLayers);
        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = sprintf(
                'start /B "" py -u %s --ward-code %s --layers %s --zoom %d >> %s 2>&1',
                escapeshellarg($script),
                escapeshellarg($wardCode),
                escapeshellarg($layersArg),
                $zoom,
                escapeshellarg($logFile)
            );
            @pclose(@popen($cmd, 'r'));
        } else {
            $cmd = sprintf(
                'nohup python3 -u %s --ward-code %s --layers %s --zoom %d >> %s 2>&1 &',
                escapeshellarg($script),
                escapeshellarg($wardCode),
                escapeshellarg($layersArg),
                $zoom,
                escapeshellarg($logFile)
            );
            @exec($cmd);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã khởi chạy tool nhận diện vệ tinh AI chạy nền.',
            'data' => $status,
        ]);
    }

    public function refineVungDua(Request $request): JsonResponse
    {
        $commune = trim((string) $request->input('commune', ''));
        $zoom = max(16, min(18, (int) $request->input('zoom', 17)));

        $script = base_path('scripts/satellite_ai/refine_vung_dua_fastsam.py');
        $logFile = storage_path('logs/satellite_ai_detect.log');
        $label = $commune !== '' ? $commune : 'Tất cả';
        @file_put_contents($logFile, '['.now()->format('H:i:s')."] Bắt đầu tinh chỉnh Vùng dừa (FastSAM-x) cho: {$label} (zoom {$zoom})...\n");

        $status = [
            'status' => 'running',
            'task' => 'refine_vung_dua',
            'ward_code' => $commune,
            'zoom' => $zoom,
            'started_at' => now()->toIso8601String(),
            'cache_cleared' => false,
            'message' => "Đang tinh chỉnh Vùng dừa (FastSAM-x) cho {$label}...",
        ];
        Cache::put('satellite_ai_detect_status', $status, now()->addHours(2));

        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = sprintf(
                'start /B "" py -u %s --commune %s --zoom %d >> %s 2>&1',
                escapeshellarg($script),
                escapeshellarg($commune),
                $zoom,
                escapeshellarg($logFile)
            );
            @pclose(@popen($cmd, 'r'));
        } else {
            $cmd = sprintf(
                'nohup python3 -u %s --commune %s --zoom %d >> %s 2>&1 &',
                escapeshellarg($script),
                escapeshellarg($commune),
                $zoom,
                escapeshellarg($logFile)
            );
            @exec($cmd);
        }

        return response()->json([
            'success' => true,
            'message' => "Đã khởi chạy tinh chỉnh Vùng dừa (FastSAM-x) cho {$label}.",
            'data' => $status,
        ]);
    }

    public function detectStatus(): JsonResponse
    {
        $cached = Cache::get('satellite_ai_detect_status');
        $logFile = storage_path('logs/satellite_ai_detect.log');
        $rawLog = is_file($logFile) ? (string) @file_get_contents($logFile) : '';
        $lines = $rawLog !== '' ? array_slice(preg_split('/\r\n|\r|\n/', trim($rawLog)) ?: [], -60) : [];

        $state = is_array($cached) ? ($cached['status'] ?? 'idle') : 'idle';
        if ($rawLog !== '') {
            if (str_contains($rawLog, '=== SUMMARY_JSON ===') || str_contains($rawLog, '[VungDua-FastSAM] Hoàn tất!')) {
                $state = 'completed';
                if (is_array($cached) && empty($cached['cache_cleared'])) {
                    if (($cached['task'] ?? '') === 'refine_vung_dua') {
                        app(VungDuaTileService::class)->clearCache();
                    } else {
                        $this->tileService->clearCache();
                    }
                    $cached['status'] = 'completed';
                    $cached['cache_cleared'] = true;
                    Cache::put('satellite_ai_detect_status', $cached, now()->addHours(2));
                }
            } elseif (preg_match('/Traceback|ModuleNotFoundError|ImportError|SyntaxError|Không tìm thấy|is not recognized/i', $rawLog)) {
                $state = 'failed';
                if (is_array($cached)) {
                    $cached['status'] = 'failed';
                    Cache::put('satellite_ai_detect_status', $cached, now()->addHours(2));
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $state,
                'ward_code' => is_array($cached) ? ($cached['ward_code'] ?? null) : null,
                'started_at' => is_array($cached) ? ($cached['started_at'] ?? null) : null,
                'log' => implode("\n", $lines),
                'updated_at' => is_file($logFile) ? date('Y-m-d H:i:s', (int) filemtime($logFile)) : null,
            ],
        ]);
    }

    public function syncRelease(Request $request): JsonResponse
    {
        $wardCode = trim((string) $request->input('ward_code', ''));
        $layers = $request->input('layers', []);
        if (! is_array($layers)) {
            $layers = [];
        }

        $communeName = null;
        if ($wardCode !== '') {
            $wardName = DB::table('province')->where('ProvinceCode', $wardCode)->value('ProvinceName');
            if (is_string($wardName) && $wardName !== '') {
                $communeName = trim((string) preg_replace('/^(Xã|Phường|Thị trấn)\s+/iu', '', $wardName));
            }
        }

        try {
            $result = $this->syncService->syncToRelease($wardCode !== '' ? $wardCode : null, $layers, $communeName);

            return response()->json([
                'success' => true,
                'message' => "Đã đồng bộ {$result['total_synced']} bản ghi lên DB Release ({$result['release_database']}).",
                'data' => $result,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi đồng bộ Release: '.$e->getMessage(),
            ], 500);
        }
    }

    public function tilePng(string $layer, int $z, int $x, int $y): Response
    {
        if (! $this->tileService->supportsLayer($layer)) {
            abort(404, 'Layer không tồn tại.');
        }

        if ($z < 0 || $z > 20 || $x < 0 || $y < 0) {
            abort(422, 'Tọa độ tile không hợp lệ.');
        }

        $png = $this->tileService->getOrRenderPngTile($layer, $z, $x, $y);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }

    public function identify(Request $request): JsonResponse
    {
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return response()->json(['data' => null, 'message' => 'Tọa độ không hợp lệ.'], 422);
        }

        $zoom = (int) $request->query('zoom', 14);
        $rawLayers = trim((string) $request->query('layers', ''));
        $layers = $rawLayers !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $rawLayers))))
            : [];

        $item = $this->tileService->identifyFeature((float) $lat, (float) $lng, $zoom, $layers);

        return response()->json(['data' => $item]);
    }

    public function clearCache(Request $request): JsonResponse
    {
        $layer = $request->input('layer');
        $this->tileService->clearCache(is_string($layer) && $layer !== '' ? $layer : null);
        if (! is_string($layer) || $layer === '' || $layer === 'vung_duas') {
            app(VungDuaTileService::class)->clearCache();
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa cache tile và Cache Index của lớp vệ tinh AI & Vùng dừa.',
        ]);
    }
}
