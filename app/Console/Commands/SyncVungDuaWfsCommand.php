<?php

namespace App\Console\Commands;

use App\Services\VungDuaTileService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SyncVungDuaWfsCommand extends Command
{
    protected $signature = 'vung-dua:sync-wfs
                            {--url=https://maps.vdapes.com/geoserver/wfs : Endpoint GeoServer WFS}
                            {--layer=CocoNext:vw_dua_vinhlong : Tên layer WFS}
                            {--user= : Username GeoServer (nếu WFS yêu cầu Basic Auth)}
                            {--password= : Password GeoServer (nếu WFS yêu cầu Basic Auth)}
                            {--province-code=86 : Mã tỉnh gắn cho bản ghi}
                            {--communes=Xã Tiểu Cần,Xã Tập Ngãi,Xã Phong Thạnh,Xã Hùng Hòa,Xã Tân Hòa,Xã Tân An : Danh sách xã cần lấy (phân tách dấu phẩy, truyền "all" để lấy hết)}
                            {--page-size=500 : Số feature mỗi trang WFS}
                            {--start-index=0 : Vị trí startIndex bắt đầu (dùng để chạy tiếp nếu cần)}
                            {--sort-by=id : Cột sắp xếp bắt buộc khi phân trang View không có primary key}
                            {--max-pages=200 : Giới hạn số trang tối đa}
                            {--timeout=120 : Timeout mỗi request (giây)}
                            {--replace : Xóa dữ liệu cũ trước khi đồng bộ}
                            {--dry-run : Chỉ tải trang đầu để kiểm tra, không ghi DB}';

    protected $description = 'Đồng bộ dữ liệu vùng dừa (Polygon + thuộc tính) từ GeoServer WFS vào bảng vung_duas';

    private const VALID_CLASSIFICATIONS = [
        'unclassified',
        'conventional',
        'organic_planned',
        'organic_converting',
        'organic_certified',
    ];

    public function handle(VungDuaTileService $tileService): int
    {
        $url = trim((string) $this->option('url'));
        $layer = trim((string) $this->option('layer'));
        $user = trim((string) $this->option('user'));
        $password = (string) $this->option('password');
        $provinceCode = trim((string) $this->option('province-code'));
        $communesOption = trim((string) $this->option('communes'));
        $communeList = ($communesOption !== '' && mb_strtolower($communesOption, 'UTF-8') !== 'all')
            ? array_values(array_filter(array_map('trim', explode(',', $communesOption))))
            : [];
        $pageSize = max(50, min((int) $this->option('page-size'), 2000));
        $sortBy = trim((string) $this->option('sort-by'));
        $maxPages = max(1, (int) $this->option('max-pages'));
        $timeout = max(15, (int) $this->option('timeout'));
        $replace = (bool) $this->option('replace');
        $dryRun = (bool) $this->option('dry-run');

        $this->info("Đang kết nối GeoServer WFS: {$url} (layer: {$layer})...");
        if (! empty($communeList)) {
            $this->info('Lọc theo xã: '.implode(', ', $communeList));
        }

        $startIndex = max(0, (int) $this->option('start-index'));
        $page = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $totalFetched = 0;
        $cleared = false;

        if ($replace && ! $dryRun) {
            DB::reconnect();
            DB::table('vung_duas')->delete();
            $this->comment('Đã xóa dữ liệu cũ trong bảng vung_duas.');
        }

        while ($page < $maxPages) {
            $page++;
            try {
                $http = Http::timeout($timeout)->withHeaders(['Accept' => 'application/json']);
                if ($user !== '') {
                    $http = $http->withBasicAuth($user, $password);
                }

                $queryParams = [
                    'service' => 'WFS',
                    'version' => '2.0.0',
                    'request' => 'GetFeature',
                    'typeNames' => $layer,
                    'outputFormat' => 'application/json',
                    'srsName' => 'EPSG:4326',
                    'count' => $pageSize,
                    'startIndex' => $startIndex,
                ];
                if ($sortBy !== '') {
                    $queryParams['sortBy'] = $sortBy;
                }
                if (! empty($communeList)) {
                    $escaped = array_map(
                        static fn (string $name): string => "'".str_replace("'", "''", $name)."'",
                        $communeList
                    );
                    $queryParams['cql_filter'] = 'commune_name IN ('.implode(',', $escaped).')';
                }

                $response = $http->get($url, $queryParams);

                if (! $response->successful()) {
                    $body = $response->body();
                    if (preg_match('/<ows:ExceptionText>(.*?)<\/ows:ExceptionText>/s', $body, $m)) {
                        $this->error("WFS lỗi HTTP {$response->status()}: ".trim($m[1]));
                    } else {
                        $this->error("WFS trả về lỗi HTTP {$response->status()}: ".Str::limit($body, 1000));
                    }

                    return self::FAILURE;
                }

                $payload = $response->json();
            } catch (Throwable $e) {
                $this->error('Lỗi kết nối WFS: '.$e->getMessage());

                return self::FAILURE;
            }

            $features = is_array($payload['features'] ?? null) ? $payload['features'] : [];
            if (empty($features)) {
                break;
            }

            $records = [];
            foreach ($features as $idx => $feature) {
                $record = $this->transformFeature($feature, $startIndex + $idx + 1, $provinceCode);
                if ($record) {
                    $records[] = $record;
                }
            }

            $totalFetched += count($records);
            $this->line("Trang {$page} (startIndex={$startIndex}): nhận ".count($features).' features, hợp lệ '.count($records).'.');

            if ($dryRun) {
                $this->warn('[DRY-RUN] Chỉ kiểm tra trang đầu — không ghi vào database.');
                $this->table(
                    ['source_fid', 'ma_vung', 'ten_vung', 'classification', 'geometry_type', 'toado'],
                    array_map(static fn (array $r): array => [
                        $r['source_fid'],
                        $r['ma_vung'],
                        Str::limit($r['ten_vung'], 36),
                        $r['classification'],
                        $r['geometry_type'],
                        $r['toado'] ?? '-',
                    ], array_slice($records, 0, 15))
                );

                return self::SUCCESS;
            }

            if (! empty($records)) {
                $now = now();
                DB::reconnect();

                // Dùng upsert theo chunk nhỏ (10 bản ghi) + tự reconnect & fallback từng dòng nếu vượt max_allowed_packet
                $updateCols = [
                    'ten_vung',
                    'classification',
                    'province_code',
                    'dien_tich_ha',
                    'geometry_type',
                    'polygon',
                    'toado',
                    'source_properties',
                    'updated_at',
                ];

                foreach (array_chunk($records, 10) as $chunk) {
                    $upsertRows = array_map(static fn (array $r): array => [
                        'source_fid' => $r['source_fid'],
                        'ma_vung' => $r['ma_vung'],
                        'ten_vung' => $r['ten_vung'],
                        'classification' => $r['classification'],
                        'province_code' => $r['province_code'],
                        'dien_tich_ha' => $r['dien_tich_ha'],
                        'trang_thai' => 'active',
                        'geometry_type' => $r['geometry_type'],
                        'polygon' => $r['polygon'],
                        'toado' => $r['toado'],
                        'source_properties' => $r['source_properties'],
                        'ghi_chu' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $chunk);

                    try {
                        DB::table('vung_duas')->upsert($upsertRows, ['source_fid'], $updateCols);
                        $totalInserted += count($chunk);
                    } catch (Throwable) {
                        DB::reconnect();
                        foreach ($upsertRows as $singleRow) {
                            try {
                                DB::table('vung_duas')->upsert([$singleRow], ['source_fid'], $updateCols);
                                $totalInserted++;
                            } catch (Throwable $inner) {
                                DB::reconnect();
                                $this->warn("Bỏ qua bản ghi {$singleRow['ma_vung']} (lỗi gói tin/DB): ".Str::limit($inner->getMessage(), 120));
                            }
                        }
                    }
                }
            }

            if (count($features) < $pageSize) {
                break;
            }
            $startIndex += $pageSize;
        }

        $tileService->clearCache();
        $this->info("Hoàn tất đồng bộ vùng dừa từ WFS! Tổng đọc: {$totalFetched}, Thêm mới: {$totalInserted}, Cập nhật: {$totalUpdated}.");

        return self::SUCCESS;
    }

    private function transformFeature(array $feature, int $seq, string $provinceCode): ?array
    {
        $geometry = $feature['geometry'] ?? null;
        if (! is_array($geometry) || empty($geometry['coordinates'])) {
            return null;
        }

        $props = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
        $propId = isset($props['id']) && $props['id'] !== '' ? (string) $props['id'] : null;
        $plotCode = trim((string) ($props['plot_code'] ?? ''));

        $fid = $plotCode !== ''
            ? $plotCode
            : ($propId !== null ? "dua_{$propId}" : trim((string) ($feature['id'] ?? "wfs_{$seq}")));

        $classification = trim((string) ($props['classification'] ?? 'unclassified'));
        if (! in_array($classification, self::VALID_CLASSIFICATIONS, true)) {
            $classification = 'unclassified';
        }

        $rawName = trim((string) ($props['plot_name'] ?? $props['ten_vung'] ?? $props['name'] ?? $props['commune_name'] ?? ''));
        $tenVung = $rawName !== '' ? Str::limit($rawName, 250, '') : "Vùng dừa #{$seq}";
        $maVung = $plotCode !== ''
            ? Str::limit($plotCode, 80, '')
            : ($propId !== null ? "VD-{$propId}" : sprintf('VD-%06d', $seq));

        $areaHa = null;
        if (isset($props['dien_tich_ha']) && is_numeric($props['dien_tich_ha'])) {
            $areaHa = round((float) $props['dien_tich_ha'], 4);
        } elseif (isset($props['area_ha']) && is_numeric($props['area_ha'])) {
            $areaHa = round((float) $props['area_ha'], 4);
        } elseif (isset($props['area_m2']) && is_numeric($props['area_m2'])) {
            $areaHa = round(((float) $props['area_m2']) / 10000, 4);
        }

        $fc = [
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'type' => 'Feature',
                    'properties' => array_merge($props, [
                        'ma_vung' => $maVung,
                        'ten_vung' => $tenVung,
                        'classification' => $classification,
                    ]),
                    'geometry' => $geometry,
                ],
            ],
        ];

        return [
            'source_fid' => Str::limit($fid, 120, ''),
            'ma_vung' => $maVung,
            'ten_vung' => $tenVung,
            'classification' => $classification,
            'province_code' => $provinceCode !== '' ? $provinceCode : null,
            'dien_tich_ha' => $areaHa,
            'geometry_type' => (string) ($geometry['type'] ?? 'MultiPolygon'),
            'polygon' => json_encode($fc, JSON_UNESCAPED_UNICODE),
            'toado' => $this->extractCentroid($geometry['coordinates']),
            'source_properties' => json_encode($props, JSON_UNESCAPED_UNICODE),
        ];
    }

    private function extractCentroid(array $coords): ?string
    {
        $minLng = null;
        $maxLng = null;
        $minLat = null;
        $maxLat = null;

        $walk = static function ($node) use (&$walk, &$minLng, &$maxLng, &$minLat, &$maxLat): void {
            if (! is_array($node) || empty($node)) {
                return;
            }
            if (isset($node[0], $node[1]) && is_numeric($node[0]) && is_numeric($node[1])) {
                $lng = (float) $node[0];
                $lat = (float) $node[1];
                $minLng = $minLng === null ? $lng : min($minLng, $lng);
                $maxLng = $maxLng === null ? $lng : max($maxLng, $lng);
                $minLat = $minLat === null ? $lat : min($minLat, $lat);
                $maxLat = $maxLat === null ? $lat : max($maxLat, $lat);

                return;
            }
            foreach ($node as $child) {
                $walk($child);
            }
        };

        $walk($coords);
        if ($minLat === null || $minLng === null || $maxLat === null || $maxLng === null) {
            return null;
        }

        return round(($minLat + $maxLat) / 2, 6).','.round(($minLng + $maxLng) / 2, 6);
    }
}
