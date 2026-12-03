<?php

namespace App\Services;

use App\Models\SongKenhRach;
use Illuminate\Support\Facades\File;

class SongKenhRachTileService
{
    private const TILE_SIZE = 256;

    private const SCALE = 2; // Render 512x512 rồi resample xuống 256x256 để khử răng cưa mượt mà

    public function getOrRenderTile(string $group, int $z, int $x, int $y): string
    {
        $safeGroup = in_array($group, ['all', 'song', 'kenh-rach'], true) ? $group : 'all';
        $cachePath = storage_path("app/tile-cache/song-kenh-rach/{$safeGroup}/{$z}/{$x}/{$y}.png");

        if (File::exists($cachePath)) {
            return (string) File::get($cachePath);
        }

        $pngBinary = $this->renderTilePng($safeGroup, $z, $x, $y);

        File::ensureDirectoryExists(dirname($cachePath));
        File::put($cachePath, $pngBinary);

        return $pngBinary;
    }

    public function clearCache(): void
    {
        $dir = storage_path('app/tile-cache/song-kenh-rach');
        if (File::isDirectory($dir)) {
            File::deleteDirectory($dir);
        }
    }

    private function renderTilePng(string $group, int $z, int $x, int $y): string
    {
        $renderSize = self::TILE_SIZE * self::SCALE;
        $img = imagecreatetruecolor($renderSize, $renderSize);
        imagesavealpha($img, true);
        imagealphablending($img, true);

        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);

        $loaiList = $this->resolveLoaiByZoom($group, $z);
        if (empty($loaiList)) {
            return $this->encodeResampledPng($img);
        }

        [$minLng, $minLat, $maxLng, $maxLat] = $this->tileToBbox($z, $x, $y);

        // Nới bbox cho kênh/rạch nhỏ; riêng sông lớn (loai_thuy_he = 'song') không lọc theo tâm để tránh bị cắt ngang mép tile
        $pad = $z >= 13 ? 0.04 : 0.08;
        $qMinLng = $minLng - $pad;
        $qMaxLng = $maxLng + $pad;
        $qMinLat = $minLat - $pad;
        $qMaxLat = $maxLat + $pad;

        $rows = SongKenhRach::query()
            ->select(['id', 'loai_thuy_he', 'toado', 'polygon'])
            ->whereIn('loai_thuy_he', $loaiList)
            ->whereNotNull('polygon')
            ->where('polygon', '<>', '')
            ->get()
            ->filter(function (SongKenhRach $row) use ($qMinLng, $qMaxLng, $qMinLat, $qMaxLat): bool {
                if ($row->loai_thuy_he === 'song') {
                    return true;
                }
                if (! $row->toado || ! str_contains($row->toado, ',')) {
                    return true;
                }
                [$lat, $lng] = array_map('trim', explode(',', $row->toado, 2));
                if (! is_numeric($lat) || ! is_numeric($lng)) {
                    return true;
                }
                $latF = (float) $lat;
                $lngF = (float) $lng;

                return $latF >= $qMinLat && $latF <= $qMaxLat && $lngF >= $qMinLng && $lngF <= $qMaxLng;
            });

        if ($rows->isEmpty()) {
            return $this->encodeResampledPng($img);
        }

        // Màu đặc hoàn toàn (alpha = 0, không opacity) và bỏ border trên Polygon
        // để các polygon sông chồng lấn hòa làm 1 khối đồng nhất, không bị đậm màu hay lộ đường cắt.
        $songStroke = imagecolorallocatealpha($img, 56, 189, 248, 0);      // #38BDF8 đặc (cho LineString)
        $songFill = imagecolorallocatealpha($img, 56, 189, 248, 0);        // #38BDF8 đặc (cho Polygon)
        $songWidth = ($z >= 13 ? 2 : 1) * self::SCALE;

        $kenhStroke = imagecolorallocatealpha($img, 56, 189, 248, 0);      // #38BDF8 đặc
        $kenhFill = imagecolorallocatealpha($img, 56, 189, 248, 0);        // #38BDF8 đặc
        $kenhWidth = ($z >= 14 ? 2 : 1) * self::SCALE;

        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->polygon, true);
            if (! is_array($decoded)) {
                continue;
            }
            $isSong = $row->loai_thuy_he === 'song';
            imagesetthickness($img, $isSong ? $songWidth : $kenhWidth);
            $this->drawGeoJson(
                $img,
                $decoded,
                $z,
                $x,
                $y,
                $isSong ? $songStroke : $kenhStroke,
                $isSong ? $songFill : $kenhFill
            );
        }

        return $this->encodeResampledPng($img);
    }

    private function resolveLoaiByZoom(string $group, int $z): array
    {
        if ($group === 'all') {
            if ($z < 8) {
                return [];
            }
            if ($z < 11) {
                return ['song'];
            }
            if ($z < 13) {
                return ['song', 'kenh'];
            }

            return ['song', 'kenh', 'rach', 'muong'];
        }

        if ($group === 'song') {
            return $z >= 8 ? ['song'] : [];
        }

        if ($z < 11) {
            return [];
        }
        if ($z < 13) {
            return ['kenh'];
        }

        return ['kenh', 'rach', 'muong'];
    }

    private function drawGeoJson($img, array $geojson, int $z, int $x, int $y, int $strokeColor, int $fillColor): void
    {
        $type = $geojson['type'] ?? '';
        if ($type === 'FeatureCollection') {
            foreach ($geojson['features'] ?? [] as $feature) {
                if (is_array($feature)) {
                    $this->drawGeoJson($img, $feature, $z, $x, $y, $strokeColor, $fillColor);
                }
            }

            return;
        }
        if ($type === 'Feature') {
            if (is_array($geojson['geometry'] ?? null)) {
                $this->drawGeoJson($img, $geojson['geometry'], $z, $x, $y, $strokeColor, $fillColor);
            }

            return;
        }

        $coords = $geojson['coordinates'] ?? [];
        if ($type === 'LineString') {
            $this->drawLineString($img, $coords, $z, $x, $y, $strokeColor);
        } elseif ($type === 'MultiLineString') {
            foreach ($coords as $line) {
                $this->drawLineString($img, $line, $z, $x, $y, $strokeColor);
            }
        } elseif ($type === 'Polygon') {
            $this->drawPolygon($img, $coords, $z, $x, $y, $strokeColor, $fillColor);
        } elseif ($type === 'MultiPolygon') {
            foreach ($coords as $poly) {
                $this->drawPolygon($img, $poly, $z, $x, $y, $strokeColor, $fillColor);
            }
        }
    }

    private function drawLineString($img, array $coords, int $z, int $x, int $y, int $strokeColor): void
    {
        $count = count($coords);
        if ($count < 2) {
            return;
        }

        $prev = null;
        foreach ($coords as $pt) {
            if (! is_array($pt) || ! isset($pt[0], $pt[1])) {
                continue;
            }
            [$px, $py] = $this->lonLatToTilePixel((float) $pt[0], (float) $pt[1], $z, $x, $y);
            if ($prev !== null) {
                imageline($img, (int) round($prev[0]), (int) round($prev[1]), (int) round($px), (int) round($py), $strokeColor);
            }
            $prev = [$px, $py];
        }
    }

    private function drawPolygon($img, array $rings, int $z, int $x, int $y, int $strokeColor, int $fillColor): void
    {
        if (empty($rings[0]) || ! is_array($rings[0])) {
            return;
        }

        $outer = $rings[0];
        $flatPoints = [];
        foreach ($outer as $pt) {
            if (! is_array($pt) || ! isset($pt[0], $pt[1])) {
                continue;
            }
            [$px, $py] = $this->lonLatToTilePixel((float) $pt[0], (float) $pt[1], $z, $x, $y);
            $flatPoints[] = (int) round($px);
            $flatPoints[] = (int) round($py);
        }

        if (count($flatPoints) >= 6) {
            // Chỉ tô nền đặc, bỏ border để các polygon chồng lấn không bị đường viền cắt ngang
            imagefilledpolygon($img, $flatPoints, $fillColor);
        }
    }

    /**
     * Chuyển (lon, lat) WGS84 sang tọa độ pixel cục bộ trong tile (z, x, y).
     *
     * @return array{0: float, 1: float}
     */
    private function lonLatToTilePixel(float $lon, float $lat, int $z, int $tileX, int $tileY): array
    {
        $n = pow(2, $z);
        $worldX = (($lon + 180.0) / 360.0) * $n;
        $latRad = deg2rad(max(-85.05112878, min(85.05112878, $lat)));
        $worldY = (1.0 - log(tan($latRad) + 1.0 / cos($latRad)) / M_PI) / 2.0 * $n;

        $renderSize = self::TILE_SIZE * self::SCALE;

        return [
            ($worldX - $tileX) * $renderSize,
            ($worldY - $tileY) * $renderSize,
        ];
    }

    /**
     * Chuyển tọa độ tile (z, x, y) sang bbox [minLng, minLat, maxLng, maxLat].
     *
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    private function tileToBbox(int $z, int $x, int $y): array
    {
        $n = pow(2, $z);
        $minLng = ($x / $n) * 360.0 - 180.0;
        $maxLng = (($x + 1) / $n) * 360.0 - 180.0;
        $maxLat = rad2deg(atan(sinh(M_PI * (1 - 2 * $y / $n))));
        $minLat = rad2deg(atan(sinh(M_PI * (1 - 2 * ($y + 1) / $n))));

        return [$minLng, $minLat, $maxLng, $maxLat];
    }

    private function encodeResampledPng($srcImg): string
    {
        $renderSize = self::TILE_SIZE * self::SCALE;
        $dstImg = imagecreatetruecolor(self::TILE_SIZE, self::TILE_SIZE);
        imagesavealpha($dstImg, true);
        imagealphablending($dstImg, false);
        $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
        imagefill($dstImg, 0, 0, $transparent);

        imagecopyresampled(
            $dstImg,
            $srcImg,
            0,
            0,
            0,
            0,
            self::TILE_SIZE,
            self::TILE_SIZE,
            $renderSize,
            $renderSize
        );
        imagedestroy($srcImg);

        ob_start();
        imagepng($dstImg, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($dstImg);

        return $binary;
    }
}
