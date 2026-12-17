<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class VinhLongGisTileService
{
    private const TILE_SIZE = 256;

    private const SCALE = 2; // Render 512x512 rồi resample xuống 256x256 để khử răng cưa

    private const LAYER_CONFIG = [
        'planning' => [
            'table' => 'gis_planning_zones',
            'min_zoom' => 0,
            'columns' => 'id, ma_quy_hoach, ten_khu_vuc, loai_quy_hoach, chi_gioi_xay_dung, don_vi_hanh_chinh, nam_phe_duyet',
            'stroke' => [217, 119, 6, 15],       // #D97706
            'fill' => [245, 158, 11, 75],        // rgba(245, 158, 11, ~0.4)
            'point' => [217, 119, 6, 10],
        ],
        'roads-bridges' => [
            'table' => 'gis_roads_bridges',
            'min_zoom' => 0,
            'columns' => 'id, feature_type, ten_tuyen_cau, cap_duong, chieu_dai_m, be_rong_m',
            'stroke' => [2, 132, 199, 10],       // #0284C7
            'fill' => [2, 132, 199, 60],
            'point' => [3, 105, 161, 0],         // #0369A1
        ],
        'bridge-loads' => [
            'table' => 'gis_bridge_loads',
            'min_zoom' => 0,
            'columns' => 'id, ten_cau, tuyen_duong_song, tai_trong_tan, tinh_khong_ngang_m, tinh_khong_cao_m',
            'stroke' => [255, 255, 255, 0],
            'fill' => [234, 88, 12, 15],         // #EA580C
            'point' => [234, 88, 12, 0],
        ],
        'buildings' => [
            'table' => 'gis_buildings',
            'min_zoom' => 0,
            'columns' => 'id, confidence, area_m2, height_m, building_class',
            'stroke' => [234, 88, 12, 35],       // #EA580C (cam viền)
            'fill' => [251, 146, 60, 68],        // #FB923C (cam nhạt + opacity)
            'point' => [249, 115, 22, 72],       // #F97316 (cam thanh thoát ở zoom xa, không bệt mảng)
        ],
        'retail-pois' => [
            'table' => 'gis_retail_pois',
            'min_zoom' => 0,
            'columns' => 'id, ten_cua_hang, loai_hinh, dia_chi_day_du',
            'stroke' => [255, 255, 255, 0],
            'fill' => [22, 163, 74, 15],         // #16A34A
            'point' => [22, 163, 74, 0],
        ],
    ];

    public function supportsLayer(string $layer): bool
    {
        return isset(self::LAYER_CONFIG[$layer]);
    }

    public function getOrRenderPngTile(string $layer, int $z, int $x, int $y): string
    {
        if (! $this->supportsLayer($layer)) {
            throw new InvalidArgumentException("Layer tile không hợp lệ: {$layer}");
        }

        $cachePath = storage_path("app/tile-cache/gis-vinh-long/{$layer}/{$z}/{$x}/{$y}.png");
        if (File::exists($cachePath)) {
            return (string) File::get($cachePath);
        }

        $pngBinary = $this->renderTilePng($layer, $z, $x, $y);

        File::ensureDirectoryExists(dirname($cachePath));
        File::put($cachePath, $pngBinary);

        return $pngBinary;
    }

    public function getOrFetchQuyHoachVnTile(int $z, int $x, int $y): ?string
    {
        $mergedPath = storage_path("app/tile-cache/quyhoach-vn/merged/{$z}/{$x}/{$y}.png");
        if (File::exists($mergedPath)) {
            $content = (string) File::get($mergedPath);

            return $content !== '' ? $content : null;
        }

        $rawSources = (string) env('QUYHOACH_VN_SOURCES', 'data65/qhctravinh,data144/qhcbentre');
        $sources = array_values(array_filter(array_map('trim', explode(',', $rawSources))));
        if (empty($sources)) {
            return null;
        }

        $images = [];
        foreach ($sources as $src) {
            $srcClean = trim($src, '/');
            $slug = str_replace('/', '_', $srcClean);
            $localPath = storage_path("app/tile-cache/quyhoach-vn/{$slug}/{$z}/{$x}/{$y}.png");

            $binary = null;
            if (File::exists($localPath)) {
                $binary = (string) File::get($localPath);
            } else {
                try {
                    $resp = Http::timeout(8)
                        ->withHeaders([
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                            'Referer' => 'https://quyhoachvietnam.com.vn/',
                        ])
                        ->get("https://quyhoachvietnam.com.vn/{$srcClean}/{$z}/{$x}/{$y}.png");

                    if ($resp->successful() && strlen($resp->body()) > 400) {
                        $binary = $resp->body();
                        File::ensureDirectoryExists(dirname($localPath));
                        File::put($localPath, $binary);
                    }
                } catch (\Throwable) {
                    continue;
                }
            }

            if ($binary !== null && strlen($binary) > 400) {
                $images[] = $binary;
            }
        }

        if (empty($images)) {
            return null;
        }

        if (count($images) === 1) {
            File::ensureDirectoryExists(dirname($mergedPath));
            File::put($mergedPath, $images[0]);

            return $images[0];
        }

        $canvas = imagecreatetruecolor(self::TILE_SIZE, self::TILE_SIZE);
        imagesavealpha($canvas, true);
        imagealphablending($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);

        foreach ($images as $bin) {
            $layerImg = @imagecreatefromstring($bin);
            if ($layerImg !== false) {
                imagecopy($canvas, $layerImg, 0, 0, 0, 0, imagesx($layerImg), imagesy($layerImg));
                imagedestroy($layerImg);
            }
        }

        ob_start();
        imagepng($canvas, null, 6);
        $mergedBinary = (string) ob_get_clean();
        imagedestroy($canvas);

        File::ensureDirectoryExists(dirname($mergedPath));
        File::put($mergedPath, $mergedBinary);

        return $mergedBinary;
    }

    public function getOrFetchHimawariTile(int $z, int $x, int $y): ?string
    {
        $slot = Cache::remember('quyhoach_vn:himawari_latest_slot', now()->addMinutes(10), function (): array {
            $now = now('UTC')->subMinutes(20);
            $minute = intdiv((int) $now->format('i'), 10) * 10;
            $base = $now->setTime((int) $now->format('H'), $minute, 0);

            for ($step = 0; $step < 18; $step++) {
                $dt = $base->copy()->subMinutes(10 * $step);
                $dateStr = $dt->format('Y-m-d');
                $hhmm = $dt->format('Hi');

                try {
                    $probe = Http::timeout(6)
                        ->withHeaders([
                            'User-Agent' => 'Mozilla/5.0',
                            'Referer' => 'https://quyhoachvietnam.com.vn/',
                        ])
                        ->get("https://quyhoachvietnam.com.vn/earth/data/viqy/himawari/{$dateStr}/{$hhmm}/7/60/99.jpg");

                    if ($probe->successful() && strlen($probe->body()) > 100) {
                        return ['date' => $dateStr, 'hhmm' => $hhmm];
                    }
                } catch (\Throwable) {
                    continue;
                }
            }

            return ['date' => $base->format('Y-m-d'), 'hhmm' => $base->format('Hi')];
        });

        $dateStr = $slot['date'];
        $hhmm = $slot['hhmm'];
        $cachePath = storage_path("app/tile-cache/himawari/{$dateStr}/{$hhmm}/{$z}/{$x}/{$y}.jpg");

        if (File::exists($cachePath)) {
            return (string) File::get($cachePath);
        }

        try {
            // Himawari sử dụng thứ tự {z}/{y}/{x}.jpg (VD: 7/60/99.jpg)
            $resp = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Referer' => 'https://quyhoachvietnam.com.vn/',
                ])
                ->get("https://quyhoachvietnam.com.vn/earth/data/viqy/himawari/{$dateStr}/{$hhmm}/{$z}/{$y}/{$x}.jpg");

            if ($resp->successful() && strlen($resp->body()) > 100) {
                $binary = $resp->body();
                File::ensureDirectoryExists(dirname($cachePath));
                File::put($cachePath, $binary);

                return $binary;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    public function clearQuyHoachVnCache(): void
    {
        $dir = storage_path('app/tile-cache/quyhoach-vn');
        if (File::isDirectory($dir)) {
            File::deleteDirectory($dir);
        }
    }

    public function clearHimawariCache(): void
    {
        Cache::forget('quyhoach_vn:himawari_latest_slot');
        $dir = storage_path('app/tile-cache/himawari');
        if (File::isDirectory($dir)) {
            File::deleteDirectory($dir);
        }
    }

    public function clearCache(?string $layer = null): void
    {
        if ($layer !== null && $this->supportsLayer($layer)) {
            $dir = storage_path("app/tile-cache/gis-vinh-long/{$layer}");
        } else {
            $dir = storage_path('app/tile-cache/gis-vinh-long');
        }

        if (File::isDirectory($dir)) {
            File::deleteDirectory($dir);
        }
    }

    public function getVectorTile(string $layer, int $z, int $x, int $y): string
    {
        if (! $this->supportsLayer($layer)) {
            throw new InvalidArgumentException("Layer MVT không hợp lệ: {$layer}");
        }

        $config = self::LAYER_CONFIG[$layer];
        if ($z < $config['min_zoom']) {
            return '';
        }

        $conn = DB::connection('gis_pgsql');
        if ($conn->getDriverName() !== 'pgsql') {
            return '';
        }

        $cacheKey = "vinh_long_mvt:b64:{$layer}:{$z}:{$x}:{$y}";

        $encoded = (string) Cache::remember($cacheKey, now()->addMinutes(10), function () use ($conn, $layer, $config, $z, $x, $y): string {
            $table = $config['table'];
            $cols = $config['columns'];
            $limitSql = ($layer === 'buildings' && $z < 14) ? 'LIMIT 5000' : '';

            $sql = "
                WITH bounds AS (
                    SELECT ST_TileEnvelope(?, ?, ?) AS geom_3857
                ),
                mvtgeom AS (
                    SELECT
                        {$cols},
                        ST_AsMVTGeom(
                            ST_Transform(t.geom, 3857),
                            bounds.geom_3857,
                            4096,
                            64,
                            true
                        ) AS geom
                    FROM {$table} t, bounds
                    WHERE t.geom IS NOT NULL
                      AND ST_Intersects(t.geom, ST_Transform(bounds.geom_3857, 4326))
                    {$limitSql}
                )
                SELECT ST_AsMVT(mvtgeom.*, ?, 4096, 'geom') AS mvt
                FROM mvtgeom
                WHERE geom IS NOT NULL
            ";

            $row = $conn->selectOne($sql, [$z, $x, $y, $layer]);
            if (! $row || empty($row->mvt)) {
                return '';
            }

            $raw = is_resource($row->mvt) ? (string) stream_get_contents($row->mvt) : (string) $row->mvt;

            return $raw === '' ? '' : base64_encode($raw);
        });

        if ($encoded === '') {
            return '';
        }

        $decoded = base64_decode($encoded, true);

        return $decoded === false ? '' : $decoded;
    }

    private function renderTilePng(string $layer, int $z, int $x, int $y): string
    {
        $renderSize = self::TILE_SIZE * self::SCALE;
        $img = imagecreatetruecolor($renderSize, $renderSize);
        imagesavealpha($img, true);
        imagealphablending($img, true);

        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);

        $conn = DB::connection('gis_pgsql');
        if ($conn->getDriverName() !== 'pgsql') {
            return $this->encodeResampledPng($img);
        }

        $config = self::LAYER_CONFIG[$layer];
        $table = $config['table'];

        [$minLng, $minLat, $maxLng, $maxLat] = $this->tileToBbox($z, $x, $y);
        $minMy = $this->latToMercatorY($minLat);
        $maxMy = $this->latToMercatorY($maxLat);

        $strokeColor = imagecolorallocatealpha($img, ...$config['stroke']);
        $fillColor = imagecolorallocatealpha($img, ...$config['fill']);
        $pointColor = imagecolorallocatealpha($img, ...$config['point']);
        $whiteColor = imagecolorallocatealpha($img, 255, 255, 255, 0);

        // Ở zoom thấp (< 13) với lớp buildings: gom cụm lưới mịn & chấm mảnh 2px để thấy rõ tuyến dân cư mà không bị bệt mảng
        if ($layer === 'buildings' && $z < 13) {
            $gridDeg = ($maxLng - $minLng) / 220.0;
            $rows = $conn->select(
                "
                SELECT
                    ST_X(snapped) AS lng,
                    ST_Y(snapped) AS lat,
                    COUNT(*) AS cnt
                FROM (
                    SELECT ST_SnapToGrid(ST_Centroid(geom), ?) AS snapped
                    FROM {$table}
                    WHERE geom IS NOT NULL
                      AND geom && ST_MakeEnvelope(?, ?, ?, ?, 4326)
                ) sub
                GROUP BY snapped
                ",
                [$gridDeg, $minLng, $minLat, $maxLng, $maxLat]
            );

            $dotSize = $z <= 10 ? 2 : 3;
            $half = (int) floor($dotSize / 2);
            foreach ($rows as $row) {
                [$px, $py] = $this->projectToPixel((float) $row->lng, (float) $row->lat, $minLng, $maxLng, $minMy, $maxMy, $renderSize);
                imagefilledrectangle($img, $px - $half, $py - $half, $px + $half, $py + $half, $pointColor);
            }

            return $this->encodeResampledPng($img);
        }

        // Các lớp khác hoặc buildings ở zoom >= 13: vẽ hình học đầy đủ
        $padLng = ($maxLng - $minLng) * 0.05;
        $padLat = ($maxLat - $minLat) * 0.05;
        $limitSql = ($layer === 'buildings' && $z === 13) ? 'LIMIT 15000' : 'LIMIT 25000';

        $rows = $conn->select(
            "
            SELECT ST_AsGeoJSON(geom, 6) AS geom_json
            FROM {$table}
            WHERE geom IS NOT NULL
              AND geom && ST_MakeEnvelope(?, ?, ?, ?, 4326)
            {$limitSql}
            ",
            [$minLng - $padLng, $minLat - $padLat, $maxLng + $padLng, $maxLat + $padLat]
        );

        $lineWidth = $z >= 15 ? 4 : ($z >= 13 ? 3 : 2);
        imagesetthickness($img, $lineWidth);
        $pointRadius = $z >= 15 ? 10 : ($z >= 12 ? 8 : 6);

        foreach ($rows as $row) {
            if (empty($row->geom_json)) {
                continue;
            }
            $geom = json_decode((string) $row->geom_json, true);
            if (! is_array($geom) || empty($geom['type']) || ! isset($geom['coordinates'])) {
                continue;
            }

            $this->drawGeometry(
                $img,
                $geom['type'],
                $geom['coordinates'],
                $minLng,
                $maxLng,
                $minMy,
                $maxMy,
                $renderSize,
                $fillColor,
                $strokeColor,
                $pointColor,
                $whiteColor,
                $pointRadius
            );
        }

        return $this->encodeResampledPng($img);
    }

    private function drawGeometry(
        $img,
        string $type,
        array $coords,
        float $minLng,
        float $maxLng,
        float $minMy,
        float $maxMy,
        int $size,
        int $fillColor,
        int $strokeColor,
        int $pointColor,
        int $whiteColor,
        int $pointRadius
    ): void {
        if ($type === 'Point') {
            $this->drawPoint($img, $coords, $minLng, $maxLng, $minMy, $maxMy, $size, $pointColor, $whiteColor, $pointRadius);
        } elseif ($type === 'MultiPoint') {
            foreach ($coords as $pt) {
                $this->drawPoint($img, $pt, $minLng, $maxLng, $minMy, $maxMy, $size, $pointColor, $whiteColor, $pointRadius);
            }
        } elseif ($type === 'LineString') {
            $this->drawLine($img, $coords, $minLng, $maxLng, $minMy, $maxMy, $size, $strokeColor);
        } elseif ($type === 'MultiLineString') {
            foreach ($coords as $line) {
                $this->drawLine($img, $line, $minLng, $maxLng, $minMy, $maxMy, $size, $strokeColor);
            }
        } elseif ($type === 'Polygon') {
            $this->drawPolygon($img, $coords, $minLng, $maxLng, $minMy, $maxMy, $size, $fillColor, $strokeColor);
        } elseif ($type === 'MultiPolygon') {
            foreach ($coords as $poly) {
                $this->drawPolygon($img, $poly, $minLng, $maxLng, $minMy, $maxMy, $size, $fillColor, $strokeColor);
            }
        }
    }

    private function drawPoint($img, array $pt, float $minLng, float $maxLng, float $minMy, float $maxMy, int $size, int $pointColor, int $whiteColor, int $radius): void
    {
        if (count($pt) < 2) {
            return;
        }
        [$px, $py] = $this->projectToPixel((float) $pt[0], (float) $pt[1], $minLng, $maxLng, $minMy, $maxMy, $size);
        imagefilledellipse($img, $px, $py, $radius * 2 + 4, $radius * 2 + 4, $whiteColor);
        imagefilledellipse($img, $px, $py, $radius * 2, $radius * 2, $pointColor);
    }

    private function drawLine($img, array $line, float $minLng, float $maxLng, float $minMy, float $maxMy, int $size, int $strokeColor): void
    {
        $count = count($line);
        if ($count < 2) {
            return;
        }
        for ($i = 0; $i < $count - 1; $i++) {
            [$x1, $y1] = $this->projectToPixel((float) $line[$i][0], (float) $line[$i][1], $minLng, $maxLng, $minMy, $maxMy, $size);
            [$x2, $y2] = $this->projectToPixel((float) $line[$i + 1][0], (float) $line[$i + 1][1], $minLng, $maxLng, $minMy, $maxMy, $size);
            imageline($img, $x1, $y1, $x2, $y2, $strokeColor);
        }
    }

    private function drawPolygon($img, array $rings, float $minLng, float $maxLng, float $minMy, float $maxMy, int $size, int $fillColor, int $strokeColor): void
    {
        if (empty($rings[0]) || ! is_array($rings[0])) {
            return;
        }

        $outer = $rings[0];
        $points = [];
        foreach ($outer as $pt) {
            if (! is_array($pt) || count($pt) < 2) {
                continue;
            }
            [$px, $py] = $this->projectToPixel((float) $pt[0], (float) $pt[1], $minLng, $maxLng, $minMy, $maxMy, $size);
            $points[] = $px;
            $points[] = $py;
        }

        $numPts = intdiv(count($points), 2);
        if ($numPts < 3) {
            return;
        }

        imagefilledpolygon($img, $points, $fillColor);
        imagepolygon($img, $points, $strokeColor);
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
