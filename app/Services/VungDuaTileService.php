<?php

namespace App\Services;

use App\Models\VungDua;
use Illuminate\Support\Facades\File;

class VungDuaTileService
{
    private const TILE_SIZE = 256;

    private const SCALE = 2;

    public function getOrRenderTile(string $group, int $z, int $x, int $y): string
    {
        $safeGroup = $group === 'all' ? 'all' : 'all';
        $cachePath = storage_path("app/tile-cache/vung-dua/{$safeGroup}/{$z}/{$x}/{$y}.png");

        if (File::exists($cachePath)) {
            return (string) File::get($cachePath);
        }

        $pngBinary = $this->renderTilePng($z, $x, $y);

        File::ensureDirectoryExists(dirname($cachePath));
        File::put($cachePath, $pngBinary);

        return $pngBinary;
    }

    public function clearCache(): void
    {
        $dir = storage_path('app/tile-cache/vung-dua');
        if (File::isDirectory($dir)) {
            File::deleteDirectory($dir);
        }
    }

    private function renderTilePng(int $z, int $x, int $y): string
    {
        $renderSize = self::TILE_SIZE * self::SCALE;
        $img = imagecreatetruecolor($renderSize, $renderSize);
        imagesavealpha($img, true);
        imagealphablending($img, true);

        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);

        if ($z < 8) {
            return $this->encodeResampledPng($img);
        }

        [$minLng, $minLat, $maxLng, $maxLat] = $this->tileToBbox($z, $x, $y);
        $pad = $z >= 13 ? 0.02 : 0.05;
        $qMinLng = $minLng - $pad;
        $qMaxLng = $maxLng + $pad;
        $qMinLat = $minLat - $pad;
        $qMaxLat = $maxLat + $pad;

        $rows = VungDua::query()
            ->select(['id', 'classification', 'toado', 'polygon'])
            ->whereNotNull('polygon')
            ->where('polygon', '<>', '')
            ->get()
            ->filter(function (VungDua $row) use ($qMinLng, $qMaxLng, $qMinLat, $qMaxLat): bool {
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

        // Bảng màu đậm, rõ nét trên cả nền hành chính và ảnh vệ tinh
        $palette = [
            'unclassified' => imagecolorallocatealpha($img, 21, 128, 61, 0),       // #15803d
            'conventional' => imagecolorallocatealpha($img, 21, 128, 61, 0),       // #15803d
            'organic_planned' => imagecolorallocatealpha($img, 3, 105, 161, 0),    // #0369a1
            'organic_converting' => imagecolorallocatealpha($img, 217, 119, 6, 0), // #d97706
            'organic_certified' => imagecolorallocatealpha($img, 6, 78, 59, 0),    // #064e3b
        ];
        $borderColor = imagecolorallocatealpha($img, 5, 46, 22, 15); // #052e16
        $drawBorder = $z >= 13;
        imagesetthickness($img, 1);

        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->polygon, true);
            if (! is_array($decoded)) {
                continue;
            }
            $fill = $palette[$row->classification] ?? $palette['unclassified'];
            $this->drawGeoJson($img, $decoded, $z, $x, $y, $fill, $drawBorder ? $borderColor : null);
        }

        return $this->encodeResampledPng($img);
    }

    private function drawGeoJson($img, array $geojson, int $z, int $x, int $y, int $fillColor, ?int $borderColor): void
    {
        $type = $geojson['type'] ?? '';
        if ($type === 'FeatureCollection') {
            foreach ($geojson['features'] ?? [] as $feature) {
                if (is_array($feature)) {
                    $this->drawGeoJson($img, $feature, $z, $x, $y, $fillColor, $borderColor);
                }
            }

            return;
        }
        if ($type === 'Feature') {
            if (is_array($geojson['geometry'] ?? null)) {
                $this->drawGeoJson($img, $geojson['geometry'], $z, $x, $y, $fillColor, $borderColor);
            }

            return;
        }

        $coords = $geojson['coordinates'] ?? [];
        if ($type === 'Polygon') {
            $this->drawPolygon($img, $coords, $z, $x, $y, $fillColor, $borderColor);
        } elseif ($type === 'MultiPolygon') {
            foreach ($coords as $poly) {
                $this->drawPolygon($img, $poly, $z, $x, $y, $fillColor, $borderColor);
            }
        }
    }

    private function drawPolygon($img, array $rings, int $z, int $x, int $y, int $fillColor, ?int $borderColor): void
    {
        if (empty($rings[0]) || ! is_array($rings[0])) {
            return;
        }

        $flatPoints = [];
        foreach ($rings[0] as $pt) {
            if (! is_array($pt) || ! isset($pt[0], $pt[1])) {
                continue;
            }
            [$px, $py] = $this->lonLatToTilePixel((float) $pt[0], (float) $pt[1], $z, $x, $y);
            $flatPoints[] = (int) round($px);
            $flatPoints[] = (int) round($py);
        }

        if (count($flatPoints) >= 6) {
            imagefilledpolygon($img, $flatPoints, $fillColor);
            if ($borderColor !== null) {
                imagepolygon($img, $flatPoints, $borderColor);
            }
        }
    }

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

        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, self::TILE_SIZE, self::TILE_SIZE, $renderSize, $renderSize);
        imagedestroy($srcImg);

        ob_start();
        imagepng($dstImg, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($dstImg);

        return $binary;
    }
}
