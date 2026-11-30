<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class SyncVinhLongProvinceCommand extends Command
{
    /**
     * Tên command và tham số tùy chọn.
     */
    protected $signature = 'province:sync-vinh-long
                            {--path=docs/86_vinh_long : Đường dẫn thư mục chứa dữ liệu GeoJSON Vĩnh Long}
                            {--dry-run : Chỉ đọc và kiểm tra dữ liệu, không ghi vào database}';

    /**
     * Mô tả command.
     */
    protected $description = 'Insert/Update dữ liệu tỉnh Vĩnh Long và các phường/xã từ thư mục GeoJSON vào bảng province';

    public function handle(): int
    {
        $relativePath = (string) $this->option('path');
        $baseDir = base_path($relativePath);
        $dryRun = (bool) $this->option('dry-run');

        if (! File::isDirectory($baseDir)) {
            $this->error("Không tìm thấy thư mục: {$baseDir}");

            return self::FAILURE;
        }

        $provinceFile = $baseDir.DIRECTORY_SEPARATOR.'86_vinh_long.geojson';
        if (! File::exists($provinceFile)) {
            $this->error("Không tìm thấy file tỉnh: {$provinceFile}");

            return self::FAILURE;
        }

        $provinceRecord = $this->parseGeoJsonFile($provinceFile, null);
        if (! $provinceRecord) {
            $this->error('Không thể parse dữ liệu GeoJSON của tỉnh Vĩnh Long.');

            return self::FAILURE;
        }

        $wardsDir = $baseDir.DIRECTORY_SEPARATOR.'wards';
        $wardFiles = File::isDirectory($wardsDir) ? File::files($wardsDir) : [];

        $records = [$provinceRecord];
        $parentCode = $provinceRecord['ProvinceCode'];

        foreach ($wardFiles as $file) {
            if (strtolower($file->getExtension()) !== 'geojson') {
                continue;
            }
            $wardRecord = $this->parseGeoJsonFile($file->getPathname(), $parentCode);
            if ($wardRecord) {
                $records[] = $wardRecord;
            } else {
                $this->warn("Bỏ qua file lỗi định dạng: {$file->getFilename()}");
            }
        }

        $this->info('Tổng số đơn vị hành chính đọc được: '.count($records).' (1 tỉnh + '.(count($records) - 1).' phường/xã).');

        if ($dryRun) {
            $this->warn('[DRY-RUN] Chế độ kiểm thử — không ghi dữ liệu vào bảng province.');
            $this->table(
                ['ProvinceCode', 'ProvinceName', 'ProvinceParent', 'toado', 'Polygon bytes'],
                array_map(static fn (array $r): array => [
                    $r['ProvinceCode'],
                    $r['ProvinceName'],
                    $r['ProvinceParent'] ?? '-',
                    $r['toado'] ?? '-',
                    strlen((string) $r['polygon']),
                ], array_slice($records, 0, 10))
            );

            return self::SUCCESS;
        }

        $inserted = 0;
        $updated = 0;
        $now = now();

        $bar = $this->output->createProgressBar(count($records));
        $bar->start();

        try {
            DB::transaction(function () use ($records, $now, &$inserted, &$updated, $bar): void {
                foreach ($records as $record) {
                    $code = $record['ProvinceCode'];
                    $exists = DB::table('province')->where('ProvinceCode', $code)->exists();

                    if ($exists) {
                        DB::table('province')
                            ->where('ProvinceCode', $code)
                            ->update([
                                'ProvinceName' => $record['ProvinceName'],
                                'ProvinceName_en' => $record['ProvinceName_en'],
                                'Description' => $record['Description'],
                                'ProvinceParent' => $record['ProvinceParent'],
                                'polygon' => $record['polygon'],
                                'toado' => $record['toado'],
                                'updated_at' => $now,
                            ]);
                        $updated++;
                    } else {
                        DB::table('province')->insert([
                            'ProvinceCode' => $code,
                            'ProvinceName' => $record['ProvinceName'],
                            'ProvinceName_en' => $record['ProvinceName_en'],
                            'ProvinceName_zh' => null,
                            'Description' => $record['Description'],
                            'ProvinceParent' => $record['ProvinceParent'],
                            'polygon' => $record['polygon'],
                            'toado' => $record['toado'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        $inserted++;
                    }

                    $bar->advance();
                }
            });
        } catch (Throwable $e) {
            $bar->finish();
            $this->newLine();
            $this->error('Lỗi khi đồng bộ dữ liệu bảng province: '.$e->getMessage());

            return self::FAILURE;
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Hoàn tất đồng bộ bảng province cho Vĩnh Long! Thêm mới: {$inserted}, Cập nhật: {$updated}.");

        return self::SUCCESS;
    }

    /**
     * Đọc file GeoJSON và ánh xạ sang cấu trúc cột bảng province.
     */
    private function parseGeoJsonFile(string $filePath, ?string $parentCode): ?array
    {
        $raw = File::get($filePath);
        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return null;
        }

        $feature = null;
        if (($decoded['type'] ?? null) === 'FeatureCollection' && ! empty($decoded['features'][0])) {
            $feature = $decoded['features'][0];
        } elseif (($decoded['type'] ?? null) === 'Feature') {
            $feature = $decoded;
        }

        if (! is_array($feature)) {
            return null;
        }

        $props = $feature['properties'] ?? [];
        $code = trim((string) ($props['code'] ?? ''));
        $name = trim((string) ($props['fullName'] ?? $props['name'] ?? ''));

        if ($code === '' || $name === '') {
            return null;
        }

        $nameEn = trim((string) ($props['fullNameEn'] ?? $props['nameEn'] ?? ''));
        $descParts = [];
        if (! empty($props['postalCode'])) {
            $descParts[] = 'Mã bưu chính: '.$props['postalCode'];
        }
        if (isset($props['areaKm2']) && $props['areaKm2'] !== '') {
            $descParts[] = 'Diện tích: '.$props['areaKm2'].' km2';
        }

        $geometry = $feature['geometry'] ?? null;
        $toado = is_array($geometry) ? $this->extractCentroid($geometry) : null;

        return [
            'ProvinceCode' => $code,
            'ProvinceName' => $name,
            'ProvinceName_en' => $nameEn !== '' ? $nameEn : null,
            'Description' => ! empty($descParts) ? implode(' | ', $descParts) : null,
            'ProvinceParent' => $parentCode,
            'polygon' => json_encode($decoded, JSON_UNESCAPED_UNICODE),
            'toado' => $toado,
        ];
    }

    /**
     * Tính tọa độ tâm (lat,lng) từ bounding box của GeoJSON geometry.
     */
    private function extractCentroid(array $geometry): ?string
    {
        $minLng = null;
        $maxLng = null;
        $minLat = null;
        $maxLat = null;

        $walk = static function ($coords) use (&$walk, &$minLng, &$maxLng, &$minLat, &$maxLat): void {
            if (! is_array($coords) || empty($coords)) {
                return;
            }
            if (is_numeric($coords[0]) && isset($coords[1]) && is_numeric($coords[1])) {
                $lng = (float) $coords[0];
                $lat = (float) $coords[1];
                $minLng = $minLng === null ? $lng : min($minLng, $lng);
                $maxLng = $maxLng === null ? $lng : max($maxLng, $lng);
                $minLat = $minLat === null ? $lat : min($minLat, $lat);
                $maxLat = $maxLat === null ? $lat : max($maxLat, $lat);

                return;
            }
            foreach ($coords as $child) {
                $walk($child);
            }
        };

        $walk($geometry['coordinates'] ?? []);

        if ($minLng === null || $maxLng === null || $minLat === null || $maxLat === null) {
            return null;
        }

        $centerLat = round(($minLat + $maxLat) / 2, 6);
        $centerLng = round(($minLng + $maxLng) / 2, 6);

        return "{$centerLat},{$centerLng}";
    }
}
