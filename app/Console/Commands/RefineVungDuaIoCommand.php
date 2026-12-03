<?php

namespace App\Console\Commands;

use App\Models\VungDua;
use App\Services\VungDuaTileService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class RefineVungDuaIoCommand extends Command
{
    protected $signature = 'vung-dua:refine-io
                            {action : Hành động: export hoặc import}
                            {--file=storage/app/sam_refine/vung_dua.geojson : Đường dẫn file GeoJSON (tương đối theo thư mục dự án)}
                            {--commune= : Lọc theo tên xã khi export (vd: Xã Tiểu Cần)}
                            {--limit=0 : Giới hạn số bản ghi khi export (0 = tất cả)}
                            {--dry-run : Chế độ kiểm thử khi import, không ghi vào DB}';

    protected $description = 'Export GeoJSON vùng dừa cho công cụ AI SAM bám ảnh vệ tinh và Import ngược kết quả đã làm đẹp vào DB';

    public function handle(VungDuaTileService $tileService): int
    {
        $action = strtolower(trim((string) $this->argument('action')));
        $filePath = base_path((string) $this->option('file'));

        return match ($action) {
            'export' => $this->handleExport($filePath),
            'import' => $this->handleImport($filePath, $tileService),
            default => $this->invalidAction($action),
        };
    }

    private function invalidAction(string $action): int
    {
        $this->error("Hành động '{$action}' không hợp lệ. Chỉ hỗ trợ: export hoặc import.");

        return self::FAILURE;
    }

    private function handleExport(string $filePath): int
    {
        $commune = trim((string) $this->option('commune'));
        $limit = max(0, (int) $this->option('limit'));

        $query = VungDua::query()
            ->select(['id', 'ma_vung', 'ten_vung', 'classification', 'dien_tich_ha', 'source_properties', 'polygon'])
            ->whereNotNull('polygon')
            ->where('polygon', '<>', '')
            ->orderBy('id');

        if ($commune !== '') {
            $query->where('ten_vung', 'like', "%{$commune}%");
        }
        if ($limit > 0) {
            $query->limit($limit);
        }

        $rows = $query->get();
        $features = [];

        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->polygon, true);
            $geometry = $this->extractGeometry($decoded);
            if (! $geometry) {
                continue;
            }

            $features[] = [
                'type' => 'Feature',
                'properties' => [
                    'db_id' => $row->id,
                    'ma_vung' => $row->ma_vung,
                    'ten_vung' => $row->ten_vung,
                    'classification' => $row->classification,
                    'dien_tich_ha' => $row->dien_tich_ha,
                ],
                'geometry' => $geometry,
            ];
        }

        File::ensureDirectoryExists(dirname($filePath));
        File::put($filePath, json_encode([
            'type' => 'FeatureCollection',
            'features' => $features,
        ], JSON_UNESCAPED_UNICODE));

        $this->info('Đã export '.count($features)." vùng dừa ra file: {$filePath}");

        return self::SUCCESS;
    }

    private function handleImport(string $filePath, VungDuaTileService $tileService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! File::exists($filePath)) {
            $this->error("Không tìm thấy file: {$filePath}");

            return self::FAILURE;
        }

        $decoded = json_decode((string) File::get($filePath), true);
        $features = is_array($decoded['features'] ?? null) ? $decoded['features'] : [];
        if (empty($features)) {
            $this->warn('File GeoJSON không có feature nào.');

            return self::SUCCESS;
        }

        $this->info('Đọc được '.count($features).' features đã làm đẹp từ AI SAM.');
        if ($dryRun) {
            $this->warn('[DRY-RUN] Không ghi vào database.');

            return self::SUCCESS;
        }

        $updated = 0;
        $now = now();
        $bar = $this->output->createProgressBar(count($features));
        $bar->start();

        foreach ($features as $feature) {
            $props = $feature['properties'] ?? [];
            $dbId = $props['db_id'] ?? null;
            $geometry = $feature['geometry'] ?? null;

            if (! $dbId || ! is_array($geometry) || empty($geometry['coordinates'])) {
                $bar->advance();
                continue;
            }

            $fc = [
                'type' => 'FeatureCollection',
                'features' => [
                    [
                        'type' => 'Feature',
                        'properties' => $props,
                        'geometry' => $geometry,
                    ],
                ],
            ];

            $updateData = [
                'geometry_type' => (string) ($geometry['type'] ?? 'Polygon'),
                'polygon' => json_encode($fc, JSON_UNESCAPED_UNICODE),
                'updated_at' => $now,
            ];

            if (isset($props['refined_area_ha']) && is_numeric($props['refined_area_ha'])) {
                $updateData['dien_tich_ha'] = round((float) $props['refined_area_ha'], 4);
            }

            try {
                DB::table('vung_duas')->where('id', (int) $dbId)->update($updateData);
                $updated++;
            } catch (Throwable $e) {
                $this->newLine();
                $this->warn("Lỗi cập nhật ID {$dbId}: ".$e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $tileService->clearCache();
        $this->info("Hoàn tất cập nhật {$updated} vùng dừa và đã xóa cache tile cũ!");

        return self::SUCCESS;
    }

    private function extractGeometry(mixed $decoded): ?array
    {
        if (! is_array($decoded)) {
            return null;
        }
        if (($decoded['type'] ?? null) === 'FeatureCollection') {
            return $decoded['features'][0]['geometry'] ?? null;
        }
        if (($decoded['type'] ?? null) === 'Feature') {
            return $decoded['geometry'] ?? null;
        }
        if (isset($decoded['type'], $decoded['coordinates'])) {
            return $decoded;
        }

        return null;
    }
}
