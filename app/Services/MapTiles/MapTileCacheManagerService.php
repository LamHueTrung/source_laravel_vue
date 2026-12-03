<?php

namespace App\Services\MapTiles;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class MapTileCacheManagerService
{
    public function __construct(
        private readonly MapTileRegistry $registry
    ) {}

    public function listLayers(): array
    {
        $items = [];
        $totalTiles = 0;
        $totalBytes = 0;

        foreach ($this->registry->all() as $layer) {
            $cacheDir = $this->resolveCacheDir($layer->key());
            $stats = $this->scanCacheDirectory($cacheDir);

            $totalTiles += $stats['tile_count'];
            $totalBytes += $stats['size_bytes'];

            $items[] = [
                'key' => $layer->key(),
                'label' => $layer->label(),
                'groups' => $layer->groups(),
                'default_min_zoom' => $layer->defaultMinZoom(),
                'default_max_zoom' => $layer->defaultMaxZoom(),
                'tile_count' => $stats['tile_count'],
                'size_bytes' => $stats['size_bytes'],
                'size_human' => $this->formatBytes($stats['size_bytes']),
                'last_updated' => $stats['last_updated'],
                'zoom_breakdown' => $stats['zoom_breakdown'],
            ];
        }

        return [
            'summary' => [
                'total_layers' => count($items),
                'total_tiles' => $totalTiles,
                'total_bytes' => $totalBytes,
                'total_size_human' => $this->formatBytes($totalBytes),
            ],
            'layers' => $items,
        ];
    }

    public function precacheLayer(string $layerKey, array $options = []): array
    {
        $layer = $this->registry->get($layerKey);
        if (! $layer) {
            return [
                'success' => false,
                'message' => "Không tìm thấy lớp bản đồ '{$layerKey}'.",
            ];
        }

        $minZoom = max(0, min((int) ($options['min_zoom'] ?? $layer->defaultMinZoom()), 18));
        $maxZoom = max($minZoom, min((int) ($options['max_zoom'] ?? $layer->defaultMaxZoom()), 16));
        $provinceCode = trim((string) ($options['province_code'] ?? '86'));
        $clear = (bool) ($options['clear'] ?? false);

        $bbox = $this->resolveProvinceBbox($provinceCode);
        if (! $bbox) {
            return [
                'success' => false,
                'message' => "Không tìm thấy ranh giới tỉnh cho mã '{$provinceCode}'.",
            ];
        }

        if ($clear) {
            $layer->clearCache();
        }

        [$minLat, $minLng, $maxLat, $maxLng] = $bbox;
        $startedAt = microtime(true);
        $generated = 0;

        set_time_limit(300);

        foreach ($layer->groups() as $group) {
            for ($z = $minZoom; $z <= $maxZoom; $z++) {
                [$xMin, $yMin] = $this->lonLatToTile($minLng, $maxLat, $z);
                [$xMax, $yMax] = $this->lonLatToTile($maxLng, $minLat, $z);

                for ($x = $xMin; $x <= $xMax; $x++) {
                    for ($y = $yMin; $y <= $yMax; $y++) {
                        $layer->renderAndCacheTile($group, $z, $x, $y);
                        $generated++;
                    }
                }
            }
        }

        $elapsed = round(microtime(true) - $startedAt, 2);

        return [
            'success' => true,
            'message' => "Đã sinh xong {$generated} tile cho lớp {$layer->label()} trong {$elapsed}s.",
            'data' => [
                'layer' => $layer->key(),
                'generated_tiles' => $generated,
                'elapsed_seconds' => $elapsed,
            ],
        ];
    }

    public function clearLayerCache(string $layerKey): array
    {
        if ($layerKey === 'all') {
            foreach ($this->registry->all() as $layer) {
                $layer->clearCache();
            }

            return [
                'success' => true,
                'message' => 'Đã xóa toàn bộ cache tile của tất cả các lớp bản đồ.',
            ];
        }

        $layer = $this->registry->get($layerKey);
        if (! $layer) {
            return [
                'success' => false,
                'message' => "Không tìm thấy lớp bản đồ '{$layerKey}'.",
            ];
        }

        $layer->clearCache();

        return [
            'success' => true,
            'message' => "Đã xóa cache tile của lớp {$layer->label()}.",
        ];
    }

    private function resolveCacheDir(string $layerKey): string
    {
        $folder = str_replace('_', '-', $layerKey);

        return storage_path("app/tile-cache/{$folder}");
    }

    private function scanCacheDirectory(string $dir): array
    {
        if (! File::isDirectory($dir)) {
            return [
                'tile_count' => 0,
                'size_bytes' => 0,
                'last_updated' => null,
                'zoom_breakdown' => [],
            ];
        }

        $tileCount = 0;
        $sizeBytes = 0;
        $latestMtime = 0;
        $zoomMap = [];

        foreach (File::allFiles($dir) as $file) {
            if (strtolower($file->getExtension()) !== 'png') {
                continue;
            }
            $tileCount++;
            $sizeBytes += $file->getSize();
            $mtime = $file->getMTime();
            if ($mtime > $latestMtime) {
                $latestMtime = $mtime;
            }

            // Đường dẫn tương đối: {group}/{z}/{x}/{y}.png
            $rel = str_replace('\\', '/', $file->getRelativePathname());
            $parts = explode('/', $rel);
            if (isset($parts[1]) && is_numeric($parts[1])) {
                $z = (int) $parts[1];
                $zoomMap[$z] = ($zoomMap[$z] ?? 0) + 1;
            }
        }

        ksort($zoomMap);

        return [
            'tile_count' => $tileCount,
            'size_bytes' => $sizeBytes,
            'last_updated' => $latestMtime > 0 ? date('Y-m-d H:i:s', $latestMtime) : null,
            'zoom_breakdown' => $zoomMap,
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 2).' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 2).' MB';
        }

        return round($bytes / 1073741824, 2).' GB';
    }

    private function lonLatToTile(float $lon, float $lat, int $z): array
    {
        $n = pow(2, $z);
        $x = (int) floor((($lon + 180.0) / 360.0) * $n);
        $latRad = deg2rad(max(-85.05112878, min(85.05112878, $lat)));
        $y = (int) floor((1.0 - log(tan($latRad) + 1.0 / cos($latRad)) / M_PI) / 2.0 * $n);

        return [max(0, $x), max(0, $y)];
    }

    private function resolveProvinceBbox(string $provinceCode): ?array
    {
        if ($provinceCode === '') {
            return null;
        }

        try {
            $row = DB::table('province')
                ->select(['ProvinceCode', 'polygon'])
                ->where('ProvinceCode', $provinceCode)
                ->first();
        } catch (Throwable) {
            return null;
        }

        if (! $row || empty($row->polygon)) {
            return null;
        }

        $decoded = json_decode((string) $row->polygon, true);
        if (! is_array($decoded)) {
            return null;
        }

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

        $walk($decoded);

        if ($minLat === null || $minLng === null || $maxLat === null || $maxLng === null) {
            return null;
        }

        return [$minLat, $minLng, $maxLat, $maxLng];
    }
}
