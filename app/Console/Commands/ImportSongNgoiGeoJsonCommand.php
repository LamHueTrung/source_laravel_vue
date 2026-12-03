<?php

namespace App\Console\Commands;

use App\Services\SongKenhRachTileService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class ImportSongNgoiGeoJsonCommand extends Command
{
    protected $signature = 'song-kenh-rach:import-geojson
                            {--path=docs/LayerSongNgoiFinal.geojson : Đường dẫn file GeoJSON sông ngòi}
                            {--province-code=86 : Mã tỉnh trong bảng province (dùng để gắn province_code và lọc bbox nếu không truyền --all)}
                            {--all : Import toàn bộ feature trong file, không lọc theo bbox tỉnh}
                            {--replace : Xóa dữ liệu cũ trong bảng song_kenh_rachs trước khi nạp dữ liệu mới}
                            {--dry-run : Chỉ đọc và thống kê, không ghi vào database}';

    protected $description = 'Import dữ liệu lớp sông ngòi chuẩn từ file GeoJSON (LayerSongNgoiFinal.geojson) vào bảng song_kenh_rachs';

    public function handle(SongKenhRachTileService $tileService): int
    {
        $relativePath = (string) $this->option('path');
        $filePath = base_path($relativePath);
        $provinceCode = trim((string) $this->option('province-code'));
        $importAll = (bool) $this->option('all');
        $replace = (bool) $this->option('replace');
        $dryRun = (bool) $this->option('dry-run');

        if (! File::exists($filePath)) {
            $this->error("Không tìm thấy file GeoJSON: {$filePath}");

            return self::FAILURE;
        }

        $this->info("Đang đọc file: {$filePath} ...");
        $decoded = json_decode((string) File::get($filePath), true);
        if (! is_array($decoded) || ($decoded['type'] ?? null) !== 'FeatureCollection') {
            $this->error('File GeoJSON không hợp lệ (cần dạng FeatureCollection).');

            return self::FAILURE;
        }

        $provinceBbox = (! $importAll && $provinceCode !== '')
            ? $this->resolveProvinceBbox($provinceCode)
            : null;

        if ($provinceBbox) {
            $this->info(sprintf(
                'Đang lọc theo bbox tỉnh %s: %.6f,%.6f,%.6f,%.6f',
                $provinceCode,
                $provinceBbox[0],
                $provinceBbox[1],
                $provinceBbox[2],
                $provinceBbox[3]
            ));
        }

        $features = is_array($decoded['features'] ?? null) ? $decoded['features'] : [];
        $records = [];
        $skippedEmpty = 0;
        $skippedOutside = 0;

        foreach ($features as $idx => $feature) {
            $geometry = $feature['geometry'] ?? null;
            if (! is_array($geometry) || empty($geometry['coordinates'])) {
                $skippedEmpty++;
                continue;
            }

            $featBbox = $this->extractBoundingBox($geometry['coordinates']);
            if (! $featBbox) {
                $skippedEmpty++;
                continue;
            }

            if ($provinceBbox && ! $this->bboxesIntersect($featBbox, $provinceBbox)) {
                $skippedOutside++;
                continue;
            }

            $props = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $seq = $idx + 1;
            $maTuyen = sprintf('SN-FINAL-%04d', $seq);
            $rawName = trim((string) ($props['name'] ?? ''));
            $tenTuyen = $rawName !== '' ? Str::limit($rawName, 250, '') : "Sông ngòi #{$seq}";
            $loai = $this->detectLoai($tenTuyen, $props);
            $centerLat = round(($featBbox[0] + $featBbox[2]) / 2, 6);
            $centerLng = round(($featBbox[1] + $featBbox[3]) / 2, 6);

            $featureCollection = [
                'type' => 'FeatureCollection',
                'features' => [
                    [
                        'type' => 'Feature',
                        'properties' => array_merge($props, [
                            'ma_tuyen' => $maTuyen,
                            'name' => $tenTuyen,
                            'loai_thuy_he' => $loai,
                        ]),
                        'geometry' => $geometry,
                    ],
                ],
            ];

            $records[] = [
                'osm_uid' => "geojson/final/{$seq}",
                'ma_tuyen' => $maTuyen,
                'ten_tuyen' => $tenTuyen,
                'loai_thuy_he' => $loai,
                'province_code' => $provinceCode !== '' ? $provinceCode : null,
                'geometry_type' => (string) ($geometry['type'] ?? 'MultiPolygon'),
                'polygon' => json_encode($featureCollection, JSON_UNESCAPED_UNICODE),
                'toado' => "{$centerLat},{$centerLng}",
                'osm_tags' => json_encode($props, JSON_UNESCAPED_UNICODE),
            ];
        }

        $this->info(sprintf(
            'Tổng feature trong file: %d | Hợp lệ: %d | Bỏ qua rỗng: %d | Ngoài bbox tỉnh: %d',
            count($features),
            count($records),
            $skippedEmpty,
            $skippedOutside
        ));

        if ($dryRun) {
            $this->warn('[DRY-RUN] Không ghi dữ liệu vào database.');
            $this->table(
                ['ma_tuyen', 'ten_tuyen', 'loai_thuy_he', 'geometry_type', 'toado', 'Polygon bytes'],
                array_map(static fn (array $r): array => [
                    $r['ma_tuyen'],
                    $r['ten_tuyen'],
                    $r['loai_thuy_he'],
                    $r['geometry_type'],
                    $r['toado'],
                    strlen((string) $r['polygon']),
                ], array_slice($records, 0, 15))
            );

            return self::SUCCESS;
        }

        if (empty($records)) {
            $this->warn('Không có bản ghi hợp lệ để import.');

            return self::SUCCESS;
        }

        $now = now();
        $inserted = 0;
        $updated = 0;

        $bar = $this->output->createProgressBar(count($records));
        $bar->start();

        try {
            DB::transaction(function () use ($records, $replace, $now, &$inserted, &$updated, $bar): void {
                if ($replace) {
                    DB::table('song_kenh_rachs')->delete();
                }

                foreach (array_chunk($records, 100) as $chunk) {
                    $codes = array_column($chunk, 'ma_tuyen');
                    $existing = DB::table('song_kenh_rachs')
                        ->whereIn('ma_tuyen', $codes)
                        ->pluck('id', 'ma_tuyen')
                        ->all();

                    foreach ($chunk as $record) {
                        if (isset($existing[$record['ma_tuyen']])) {
                            DB::table('song_kenh_rachs')
                                ->where('id', $existing[$record['ma_tuyen']])
                                ->update([
                                    'osm_uid' => $record['osm_uid'],
                                    'ten_tuyen' => $record['ten_tuyen'],
                                    'loai_thuy_he' => $record['loai_thuy_he'],
                                    'province_code' => $record['province_code'],
                                    'geometry_type' => $record['geometry_type'],
                                    'polygon' => $record['polygon'],
                                    'toado' => $record['toado'],
                                    'osm_tags' => $record['osm_tags'],
                                    'updated_at' => $now,
                                ]);
                            $updated++;
                        } else {
                            DB::table('song_kenh_rachs')->insert([
                                'osm_uid' => $record['osm_uid'],
                                'ma_tuyen' => $record['ma_tuyen'],
                                'ten_tuyen' => $record['ten_tuyen'],
                                'loai_thuy_he' => $record['loai_thuy_he'],
                                'cap_quan_ly' => null,
                                'province_code' => $record['province_code'],
                                'chieu_dai_m' => null,
                                'be_rong_m' => null,
                                'dien_tich_m2' => null,
                                'trang_thai' => 'binh_thuong',
                                'geometry_type' => $record['geometry_type'],
                                'polygon' => $record['polygon'],
                                'toado' => $record['toado'],
                                'osm_tags' => $record['osm_tags'],
                                'ghi_chu' => 'Import từ LayerSongNgoiFinal.geojson',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                            $inserted++;
                        }
                        $bar->advance();
                    }
                }
            });
        } catch (Throwable $e) {
            $bar->finish();
            $this->newLine();
            $this->error('Lỗi khi import dữ liệu: '.$e->getMessage());

            return self::FAILURE;
        }

        $bar->finish();
        $this->newLine(2);

        $tileService->clearCache();
        $this->info("Hoàn tất import! Thêm mới: {$inserted}, Cập nhật: {$updated}. Đã xóa cache tile cũ.");

        return self::SUCCESS;
    }

    private function detectLoai(string $name, array $props): string
    {
        $lower = mb_strtolower($name.' '.($props['layer'] ?? ''), 'UTF-8');
        if (str_contains($lower, 'kênh') || str_contains($lower, 'kinh')) {
            return 'kenh';
        }
        if (str_contains($lower, 'rạch') || str_contains($lower, 'rach')) {
            return 'rach';
        }
        if (str_contains($lower, 'mương') || str_contains($lower, 'muong')) {
            return 'muong';
        }

        return 'song';
    }

    private function resolveProvinceBbox(string $provinceCode): ?array
    {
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

        return is_array($decoded) ? $this->extractBoundingBox($decoded) : null;
    }

    private function bboxesIntersect(array $a, array $b): bool
    {
        // [minLat, minLng, maxLat, maxLng]
        return ! ($a[2] < $b[0] || $a[0] > $b[2] || $a[3] < $b[1] || $a[1] > $b[3]);
    }

    private function extractBoundingBox(array $node): ?array
    {
        $minLng = null;
        $maxLng = null;
        $minLat = null;
        $maxLat = null;

        $walk = static function ($curr) use (&$walk, &$minLng, &$maxLng, &$minLat, &$maxLat): void {
            if (! is_array($curr) || empty($curr)) {
                return;
            }
            if (isset($curr[0], $curr[1]) && is_numeric($curr[0]) && is_numeric($curr[1])) {
                $lng = (float) $curr[0];
                $lat = (float) $curr[1];
                $minLng = $minLng === null ? $lng : min($minLng, $lng);
                $maxLng = $maxLng === null ? $lng : max($maxLng, $lng);
                $minLat = $minLat === null ? $lat : min($minLat, $lat);
                $maxLat = $maxLat === null ? $lat : max($maxLat, $lat);

                return;
            }
            foreach ($curr as $child) {
                $walk($child);
            }
        };

        $walk($node);

        if ($minLat === null || $minLng === null || $maxLat === null || $maxLng === null) {
            return null;
        }

        return [$minLat, $minLng, $maxLat, $maxLng];
    }
}
