<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SatelliteAiReleaseSyncService
{
    /**
     * Đồng bộ dữ liệu 4 bảng vệ tinh AI từ MySQL local lên MySQL release (đọc thông số từ .env-pro).
     *
     * @param  array<int, string>  $layers
     * @return array<string, mixed>
     */
    public function syncToRelease(?string $wardCode = null, array $layers = [], ?string $communeName = null): array
    {
        $envProPath = base_path('.env-pro');
        if (! File::exists($envProPath)) {
            throw new RuntimeException('Không tìm thấy file .env-pro để kết nối DB Release.');
        }

        $envPro = $this->parseEnvFile($envProPath);
        $host = $envPro['DB_HOST'] ?? '';
        $database = $envPro['DB_DATABASE'] ?? '';
        $username = $envPro['DB_USERNAME'] ?? '';
        if ($host === '' || $database === '' || $username === '') {
            throw new RuntimeException('File .env-pro thiếu thông số kết nối DB_HOST / DB_DATABASE / DB_USERNAME.');
        }

        Config::set('database.connections.release_mysql', [
            'driver' => 'mysql',
            'host' => $host,
            'port' => $envPro['DB_PORT'] ?? '3306',
            'database' => $database,
            'username' => $username,
            'password' => $envPro['DB_PASSWORD'] ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ]);

        DB::purge('release_mysql');
        $releaseConn = DB::connection('release_mysql');

        $shouldSyncVungDuas = empty($layers) || in_array('vung_duas', $layers, true);
        $targetLayers = empty($layers)
            ? array_keys(SatelliteAiTileService::SUPPORTED_LAYERS)
            : array_values(array_intersect(array_keys(SatelliteAiTileService::SUPPORTED_LAYERS), $layers));

        $syncedCounts = [];
        $now = now();

        foreach ($targetLayers as $layer) {
            if (! Schema::hasTable($layer)) {
                $syncedCounts[$layer] = 0;
                continue;
            }

            $query = DB::table($layer)->select([
                'id', 'external_id', 'ten', 'province_code', 'ward_code', 'ward_name',
                'toado', 'min_lng', 'min_lat', 'max_lng', 'max_lat',
                'polygon', 'area_m2', 'confidence', 'ndvi_mean', 'ndwi_mean', 'ndbi_mean',
                'source', 'captured_date', 'properties', 'created_at', 'updated_at',
            ]);

            if ($wardCode !== null && $wardCode !== '') {
                $query->where('ward_code', $wardCode);
            }

            $totalForLayer = 0;
            $query->orderBy('id')->chunk(500, function ($rows) use ($releaseConn, $layer, $now, &$totalForLayer): void {
                $payload = [];
                $localIds = [];
                foreach ($rows as $r) {
                    $localIds[] = $r->id;
                    $payload[] = [
                        'external_id' => $r->external_id,
                        'ten' => $r->ten,
                        'province_code' => $r->province_code,
                        'ward_code' => $r->ward_code,
                        'ward_name' => $r->ward_name,
                        'toado' => $r->toado,
                        'min_lng' => $r->min_lng,
                        'min_lat' => $r->min_lat,
                        'max_lng' => $r->max_lng,
                        'max_lat' => $r->max_lat,
                        'polygon' => $r->polygon,
                        'area_m2' => $r->area_m2,
                        'confidence' => $r->confidence,
                        'ndvi_mean' => $r->ndvi_mean,
                        'ndwi_mean' => $r->ndwi_mean,
                        'ndbi_mean' => $r->ndbi_mean,
                        'source' => $r->source,
                        'captured_date' => $r->captured_date,
                        'properties' => $r->properties,
                        'synced_release_at' => $now,
                        'created_at' => $r->created_at ?? $now,
                        'updated_at' => $now,
                    ];
                }

                $releaseConn->table($layer)->upsert(
                    $payload,
                    ['external_id'],
                    [
                        'ten', 'ward_code', 'ward_name', 'toado',
                        'min_lng', 'min_lat', 'max_lng', 'max_lat',
                        'polygon', 'area_m2', 'confidence', 'ndvi_mean', 'ndwi_mean', 'ndbi_mean',
                        'captured_date', 'properties', 'synced_release_at', 'updated_at',
                    ]
                );

                DB::table($layer)->whereIn('id', $localIds)->update(['synced_release_at' => $now]);
                $totalForLayer += count($payload);
            });

            $syncedCounts[$layer] = $totalForLayer;
        }

        // Đồng bộ thêm bảng vung_duas (nếu người dùng chọn 'vung_duas' hoặc đồng bộ tất cả)
        if ($shouldSyncVungDuas && Schema::hasTable('vung_duas')) {
            $vdQuery = DB::table('vung_duas')
                ->select(['id', 'polygon', 'dien_tich_ha', 'toado', 'updated_at'])
                ->whereNotNull('polygon')
                ->where('polygon', '<>', '');

            if ($communeName !== null && $communeName !== '') {
                $vdQuery->where('ten_vung', 'like', "%{$communeName}%");
            }

            $vdCount = 0;
            $vdQuery->orderBy('id')->chunk(200, function ($rows) use ($releaseConn, $now, &$vdCount): void {
                foreach ($rows as $r) {
                    $affected = $releaseConn->table('vung_duas')
                        ->where('id', $r->id)
                        ->update([
                            'polygon' => $r->polygon,
                            'dien_tich_ha' => $r->dien_tich_ha,
                            'toado' => $r->toado,
                            'updated_at' => $now,
                        ]);
                    if ($affected > 0) {
                        $vdCount++;
                    }
                }
            });
            $syncedCounts['vung_duas'] = $vdCount;
        }

        // Gọi xóa cache tile trên Release nếu APP_URL được cấu hình trong .env-pro
        $releaseCacheCleared = false;
        $releaseUrl = rtrim((string) ($envPro['APP_URL'] ?? ''), '/');
        if ($releaseUrl !== '') {
            try {
                $resp = Http::timeout(10)->post("{$releaseUrl}/api/v1/satellite-ai/tiles/clear-cache");
                $releaseCacheCleared = $resp->successful();
            } catch (\Throwable) {
                $releaseCacheCleared = false;
            }
        }

        return [
            'release_host' => $host,
            'release_database' => $database,
            'ward_code' => $wardCode,
            'synced_counts' => $syncedCounts,
            'total_synced' => array_sum($syncedCounts),
            'release_cache_cleared' => $releaseCacheCleared,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function parseEnvFile(string $path): array
    {
        $result = [];
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $result[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
        }

        return $result;
    }
}
