<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class SatelliteAiTileService
{
    private const TILE_SIZE = 256;

    private const SCALE = 2;

    public const SUPPORTED_LAYERS = [
        'cong_trinh' => [
            'label' => 'Công trình / Nhà cửa',
            'stroke' => [220, 38, 38, 25],       // #DC2626
            'fill' => [248, 113, 113, 60],       // đỏ san hô nhạt
            'point' => [220, 38, 38, 55],
        ],
        'ao_ho' => [
            'label' => 'Ao, hồ, mặt nước',
            'stroke' => [2, 132, 199, 20],       // #0284C7
            'fill' => [56, 189, 248, 55],        // xanh dương sáng
            'point' => [2, 132, 199, 50],
        ],
        'thua_ruong' => [
            'label' => 'Thửa ruộng / Đất lúa',
            'stroke' => [202, 138, 4, 25],       // #CA8A04
            'fill' => [250, 204, 21, 68],        // vàng lúa
            'point' => [202, 138, 4, 60],
        ],
        'vuon_cay' => [
            'label' => 'Vườn cây / Cây lâu năm',
            'stroke' => [21, 128, 61, 25],       // #15803D
            'fill' => [74, 222, 128, 65],        // xanh lá vườn cây
            'point' => [21, 128, 61, 55],
        ],
    ];

    public function supportsLayer(string $layer): bool
    {
        return isset(self::SUPPORTED_LAYERS[$layer]);
    }

    /**
     * Cache Index (chỉ mục không gian nhẹ) lưu ra file JSON cục bộ để không bị giới hạn max_allowed_packet của MySQL cache.
     *
     * @return array<int, array{id:int, min_lng:float, min_lat:float, max_lng:float, max_lat:float, lat:float, lng:float}>
     */
    public function getSpatialIndex(string $layer): array
    {
        if (! $this->supportsLayer($layer) || ! Schema::hasTable($layer)) {
            return [];
        }

        $indexPath = storage_path("app/tile-cache/satellite-ai/{$layer}_index.json");
        if (File::exists($indexPath)) {
            $decoded = json_decode((string) File::get($indexPath), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $rows = DB::table($layer)
            ->select(['id', 'min_lng', 'min_lat', 'max_lng', 'max_lat', 'toado'])
            ->whereNotNull('min_lng')
            ->whereNotNull('max_lng')
            ->get();

        $index = [];
        foreach ($rows as $r) {
            $lat = ((float) $r->min_lat + (float) $r->max_lat) / 2.0;
            $lng = ((float) $r->min_lng + (float) $r->max_lng) / 2.0;
            if (! empty($r->toado) && str_contains((string) $r->toado, ',')) {
                [$tLat, $tLng] = array_map('trim', explode(',', (string) $r->toado, 2));
                if (is_numeric($tLat) && is_numeric($tLng)) {
                    $lat = (float) $tLat;
                    $lng = (float) $tLng;
                }
            }
            $index[] = [
                'id' => (int) $r->id,
                'min_lng' => round((float) $r->min_lng, 6),
                'min_lat' => round((float) $r->min_lat, 6),
                'max_lng' => round((float) $r->max_lng, 6),
                'max_lat' => round((float) $r->max_lat, 6),
                'lat' => round($lat, 6),
                'lng' => round($lng, 6),
            ];
        }

        File::ensureDirectoryExists(dirname($indexPath));
        File::put($indexPath, (string) json_encode($index));

        return $index;
    }

    public function getOrRenderPngTile(string $layer, int $z, int $x, int $y): string
    {
        if (! $this->supportsLayer($layer)) {
            throw new InvalidArgumentException("Layer không hợp lệ: {$layer}");
        }

        $cachePath = storage_path("app/tile-cache/satellite-ai/{$layer}/{$z}/{$x}/{$y}.png");
        if (File::exists($cachePath)) {
            return (string) File::get($cachePath);
        }

        $png = $this->renderTilePng($layer, $z, $x, $y);
        File::ensureDirectoryExists(dirname($cachePath));
        File::put($cachePath, $png);

        return $png;
    }

    public function clearCache(?string $layer = null): void
    {
        $targets = ($layer !== null && $this->supportsLayer($layer))
            ? [$layer]
            : array_keys(self::SUPPORTED_LAYERS);

        foreach ($targets as $l) {
            Cache::forget("satellite_ai_index:{$l}");
            $indexPath = storage_path("app/tile-cache/satellite-ai/{$l}_index.json");
            if (File::exists($indexPath)) {
                File::delete($indexPath);
            }
            $dir = storage_path("app/tile-cache/satellite-ai/{$l}");
            if (File::isDirectory($dir)) {
                File::deleteDirectory($dir);
            }
        }
    }

    public function identifyFeature(float $lat, float $lng, int $zoom = 14, array $layers = []): ?array
    {
        $priority = ['cong_trinh', 'ao_ho', 'vuon_cay', 'thua_ruong'];
        $targetLayers = empty($layers)
            ? $priority
            : array_values(array_intersect($priority, $layers));

        $radiusDeg = $zoom >= 16 ? 0.00025 : ($zoom >= 14 ? 0.0006 : ($zoom >= 12 ? 0.0018 : 0.0045));

        foreach ($targetLayers as $layer) {
            $index = $this->getSpatialIndex($layer);
            if (empty($index)) {
                continue;
            }

            $candidates = [];
            foreach ($index as $item) {
                if (
                    $lng >= ($item['min_lng'] - $radiusDeg)
                    && $lng <= ($item['max_lng'] + $radiusDeg)
                    && $lat >= ($item['min_lat'] - $radiusDeg)
                    && $lat <= ($item['max_lat'] + $radiusDeg)
                ) {
                    $dist = hypot($item['lng'] - $lng, $item['lat'] - $lat);
                    $candidates[] = ['id' => $item['id'], 'dist' => $dist];
                }
            }

            if (empty($candidates)) {
                continue;
            }

            usort($candidates, static fn (array $a, array $b): int => $a['dist'] <=> $b['dist']);
            $topIds = array_column(array_slice($candidates, 0, 10), 'id');

            $rows = DB::table($layer)
                ->select(['id', 'ten', 'ward_name', 'area_m2', 'confidence', 'ndvi_mean', 'ndwi_mean', 'ndbi_mean', 'captured_date', 'source', 'polygon'])
                ->whereIn('id', $topIds)
                ->get()
                ->keyBy('id');

            $matched = null;
            foreach ($topIds as $id) {
                $row = $rows->get($id);
                if (! $row) {
                    continue;
                }
                if ($this->pointInGeoJson($lng, $lat, (string) $row->polygon)) {
                    $matched = $row;
                    break;
                }
                if ($matched === null) {
                    $matched = $row;
                }
            }

            if ($matched) {
                return $this->formatIdentifyResult($layer, $matched);
            }
        }

        return null;
    }

    private function formatIdentifyResult(string $layer, object $row): array
    {
        $label = self::SUPPORTED_LAYERS[$layer]['label'] ?? $layer;
        $area = isset($row->area_m2) ? round((float) $row->area_m2, 1) : null;
        $conf = isset($row->confidence) ? round((float) $row->confidence * 100, 1) : null;

        $details = [
            ['label' => 'Phân loại', 'value' => $label],
        ];
        if (! empty($row->ward_name)) {
            $details[] = ['label' => 'Đơn vị hành chính', 'value' => (string) $row->ward_name];
        }
        if ($area !== null) {
            $details[] = ['label' => 'Diện tích', 'value' => "{$area} m²"];
        }
        if ($conf !== null) {
            $details[] = ['label' => 'Độ tin cậy', 'value' => "{$conf}%"];
        }
        if (isset($row->ndvi_mean)) {
            $details[] = ['label' => 'NDVI (Thực vật)', 'value' => (string) round((float) $row->ndvi_mean, 3)];
        }
        if (isset($row->ndwi_mean)) {
            $details[] = ['label' => 'NDWI (Mặt nước)', 'value' => (string) round((float) $row->ndwi_mean, 3)];
        }
        if (! empty($row->captured_date)) {
            $details[] = ['label' => 'Ngày ảnh Sentinel-2', 'value' => (string) $row->captured_date];
        }

        return [
            'layer' => $layer,
            'id' => (int) $row->id,
            'title' => (string) ($row->ten ?: "{$label} #{$row->id}"),
            'subtitle' => $label,
            'description' => $area !== null ? "Diện tích: {$area} m²" : '',
            'details' => $details,
        ];
    }

    private function renderTilePng(string $layer, int $z, int $x, int $y): string
    {
        $renderSize = self::TILE_SIZE * self::SCALE;
        $img = imagecreatetruecolor($renderSize, $renderSize);
        imagesavealpha($img, true);
        imagealphablending($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);

        $index = $this->getSpatialIndex($layer);
        if (empty($index)) {
            return $this->encodeResampledPng($img);
        }

        [$minLng, $minLat, $maxLng, $maxLat] = $this->tileToBbox($z, $x, $y);
        $minMy = $this->latToMercatorY($minLat);
        $maxMy = $this->latToMercatorY($maxLat);

        $cfg = self::SUPPORTED_LAYERS[$layer];
        $strokeColor = imagecolorallocatealpha($img, ...$cfg['stroke']);
        $fillColor = imagecolorallocatealpha($img, ...$cfg['fill']);
        $pointColor = imagecolorallocatealpha($img, ...$cfg['point']);

        $matchedIds = [];
        $matchedCentroids = [];
        foreach ($index as $item) {
            if (
                $item['max_lng'] >= $minLng && $item['min_lng'] <= $maxLng
                && $item['max_lat'] >= $minLat && $item['min_lat'] <= $maxLat
            ) {
                $matchedIds[] = $item['id'];
                if ($z < 13) {
                    $matchedCentroids[] = [$item['lng'], $item['lat']];
                }
            }
        }

        if (empty($matchedIds)) {
            return $this->encodeResampledPng($img);
        }

        // Ở zoom thấp (< 13): vẽ trực tiếp từ Cache Index (không cần đọc polygon từ DB) → siêu nhanh & thấy rõ 100% ở mọi mức zoom
        if ($z < 13) {
            $dot = $z <= 10 ? 3 : 4;
            $half = (int) floor($dot / 2);
            foreach ($matchedCentroids as [$cLng, $cLat]) {
                [$px, $py] = $this->projectToPixel($cLng, $cLat, $minLng, $maxLng, $minMy, $maxMy, $renderSize);
                imagefilledrectangle($img, $px - $half, $py - $half, $px + $half, $py + $half, $pointColor);
            }

            return $this->encodeResampledPng($img);
        }

        // Zoom >= 13: chỉ lấy polygon của các ID nằm trong tile
        $rows = DB::table($layer)
            ->select(['id', 'polygon'])
            ->whereIn('id', array_slice($matchedIds, 0, 8000))
            ->get();

        imagesetthickness($img, $z >= 15 ? 3 : 2);
        foreach ($rows as $row) {
            $geom = json_decode((string) $row->polygon, true);
            if (! is_array($geom) || empty($geom['type']) || ! isset($geom['coordinates'])) {
                continue;
            }
            if ($geom['type'] === 'Polygon') {
                $this->drawPolygon($img, $geom['coordinates'], $minLng, $maxLng, $minMy, $maxMy, $renderSize, $fillColor, $strokeColor);
            } elseif ($geom['type'] === 'MultiPolygon') {
                foreach ($geom['coordinates'] as $poly) {
                    $this->drawPolygon($img, $poly, $minLng, $maxLng, $minMy, $maxMy, $renderSize, $fillColor, $strokeColor);
                }
            }
        }

        return $this->encodeResampledPng($img);
    }

    private function drawPolygon($img, array $rings, float $minLng, float $maxLng, float $minMy, float $maxMy, int $size, int $fillColor, int $strokeColor): void
    {
        if (empty($rings[0]) || ! is_array($rings[0])) {
            return;
        }
        $points = [];
        foreach ($rings[0] as $pt) {
            if (! is_array($pt) || count($pt) < 2) {
                continue;
            }
            [$px, $py] = $this->projectToPixel((float) $pt[0], (float) $pt[1], $minLng, $maxLng, $minMy, $maxMy, $size);
            $points[] = $px;
            $points[] = $py;
        }
        if (intdiv(count($points), 2) < 3) {
            return;
        }
        imagefilledpolygon($img, $points, $fillColor);
        imagepolygon($img, $points, $strokeColor);
    }

    private function pointInGeoJson(float $lng, float $lat, string $rawPolygon): bool
    {
        $geom = json_decode($rawPolygon, true);
        if (! is_array($geom) || empty($geom['type']) || empty($geom['coordinates'])) {
            return false;
        }
        if ($geom['type'] === 'Polygon') {
            return $this->pointInRing($lng, $lat, $geom['coordinates'][0] ?? []);
        }
        if ($geom['type'] === 'MultiPolygon') {
            foreach ($geom['coordinates'] as $poly) {
                if ($this->pointInRing($lng, $lat, $poly[0] ?? [])) {
                    return true;
                }
            }
        }

        return false;
    }

    private function pointInRing(float $x, float $y, array $ring): bool
    {
        $inside = false;
        $n = count($ring);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = (float) ($ring[$i][0] ?? 0);
            $yi = (float) ($ring[$i][1] ?? 0);
            $xj = (float) ($ring[$j][0] ?? 0);
            $yj = (float) ($ring[$j][1] ?? 0);

            $intersect = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi);
            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function projectToPixel(float $lng, float $lat, float $minLng, float $maxLng, float $minMy, float $maxMy, int $size): array
    {
        $x = (int) round((($lng - $minLng) / max($maxLng - $minLng, 1e-12)) * $size);
        $my = $this->latToMercatorY($lat);
        $y = (int) round((($maxMy - $my) / max($maxMy - $minMy, 1e-12)) * $size);

        return [$x, $y];
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    private function tileToBbox(int $z, int $x, int $y): array
    {
        $n = pow(2, $z);
        $minLng = ($x / $n) * 360.0 - 180.0;
        $maxLng = (($x + 1) / $n) * 360.0 - 180.0;
        $maxLat = rad2deg(atan(sinh(M_PI * (1 - (2 * $y) / $n))));
        $minLat = rad2deg(atan(sinh(M_PI * (1 - (2 * ($y + 1)) / $n))));

        return [$minLng, $minLat, $maxLng, $maxLat];
    }

    private function latToMercatorY(float $lat): float
    {
        $rad = deg2rad(max(min($lat, 85.05112878), -85.05112878));

        return log(tan(M_PI / 4 + $rad / 2));
    }

    private function encodeResampledPng($largeImg): string
    {
        $out = imagecreatetruecolor(self::TILE_SIZE, self::TILE_SIZE);
        imagesavealpha($out, true);
        imagealphablending($out, false);
        $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
        imagefill($out, 0, 0, $transparent);

        $renderSize = self::TILE_SIZE * self::SCALE;
        imagecopyresampled($out, $largeImg, 0, 0, 0, 0, self::TILE_SIZE, self::TILE_SIZE, $renderSize, $renderSize);

        ob_start();
        imagepng($out, null, 6);
        $binary = (string) ob_get_clean();

        imagedestroy($largeImg);
        imagedestroy($out);

        return $binary;
    }
}
