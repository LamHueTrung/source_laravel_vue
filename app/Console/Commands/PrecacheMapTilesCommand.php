<?php

namespace App\Console\Commands;

use App\Services\MapTiles\MapTileLayerInterface;
use App\Services\MapTiles\MapTileRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class PrecacheMapTilesCommand extends Command
{
    protected $signature = 'map:precache-tiles
                            {--layer=all : Mã lớp bản đồ cần cache (vd: song_kenh_rach hoặc all)}
                            {--group= : Chỉ định group cụ thể (mặc định chạy tất cả groups của lớp)}
                            {--province-code=86 : Mã tỉnh trong bảng province để lấy bounding box}
                            {--bbox= : Tùy chọn bbox thủ công dạng minLat,minLng,maxLat,maxLng}
                            {--min-zoom= : Mức zoom nhỏ nhất (mặc định lấy theo cấu hình lớp)}
                            {--max-zoom= : Mức zoom lớn nhất (mặc định lấy theo cấu hình lớp)}
                            {--clear : Xóa cache cũ trước khi sinh lại}
                            {--dry-run : Chỉ thống kê số lượng tile cần sinh, không ghi file}';

    protected $description = 'Sinh và lưu cache trước (pre-cache) bộ tile ảnh PNG 256x256 cho các lớp bản đồ đã đăng ký trong MapTileRegistry';

    public function handle(MapTileRegistry $registry): int
    {
        $layerKey = trim((string) $this->option('layer'));
        $groupOption = trim((string) $this->option('group'));
        $provinceCode = trim((string) $this->option('province-code'));
        $bboxOption = trim((string) $this->option('bbox'));
        $clear = (bool) $this->option('clear');
        $dryRun = (bool) $this->option('dry-run');

        $layers = $this->resolveLayers($registry, $layerKey);
        if (empty($layers)) {
            $available = implode(', ', array_keys($registry->all()));
            $this->error("Không tìm thấy lớp bản đồ '{$layerKey}'. Các lớp hiện có: {$available}");

            return self::FAILURE;
        }

        $bbox = $this->resolveBoundingBox($bboxOption, $provinceCode);
        if (! $bbox) {
            $this->error('Không xác định được bounding box. Hãy truyền --bbox=minLat,minLng,maxLat,maxLng hoặc đảm bảo bảng province có dữ liệu.');

            return self::FAILURE;
        }

        [$minLat, $minLng, $maxLat, $maxLng] = $bbox;
        $this->info("Phạm vi pre-cache bbox: {$minLat},{$minLng},{$maxLat},{$maxLng}");

        foreach ($layers as $layer) {
            $this->processLayer($layer, $groupOption, $bbox, $clear, $dryRun);
        }

        $this->info('Hoàn tất tác vụ pre-cache tile bản đồ.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, MapTileLayerInterface>
     */
    private function resolveLayers(MapTileRegistry $registry, string $layerKey): array
    {
        if ($layerKey === '' || $layerKey === 'all') {
            return array_values($registry->all());
        }

        $layer = $registry->get($layerKey);

        return $layer ? [$layer] : [];
    }

    private function processLayer(
        MapTileLayerInterface $layer,
        string $groupOption,
        array $bbox,
        bool $clear,
        bool $dryRun
    ): void {
        $minZoom = $this->option('min-zoom') !== null && $this->option('min-zoom') !== ''
            ? (int) $this->option('min-zoom')
            : $layer->defaultMinZoom();
        $maxZoom = $this->option('max-zoom') !== null && $this->option('max-zoom') !== ''
            ? (int) $this->option('max-zoom')
            : $layer->defaultMaxZoom();

        $groups = $groupOption !== '' ? [$groupOption] : $layer->groups();

        $this->newLine();
        $this->info("=== Lớp: {$layer->label()} ({$layer->key()}) | Zoom {$minZoom}..{$maxZoom} ===");

        [$minLat, $minLng, $maxLat, $maxLng] = $bbox;
        $summaryRows = [];
        $totalTiles = 0;

        for ($z = $minZoom; $z <= $maxZoom; $z++) {
            [$xMin, $yMin] = $this->lonLatToTile($minLng, $maxLat, $z);
            [$xMax, $yMax] = $this->lonLatToTile($maxLng, $minLat, $z);
            $countZ = max(0, ($xMax - $xMin + 1) * ($yMax - $yMin + 1)) * count($groups);
            $totalTiles += $countZ;
            $summaryRows[] = [$z, "{$xMin}..{$xMax}", "{$yMin}..{$yMax}", $countZ];
        }

        $this->table(['Zoom', 'X range', 'Y range', 'Số tile'], $summaryRows);
        $this->info("Tổng số tile dự kiến: {$totalTiles}");

        if ($dryRun) {
            $this->warn('[DRY-RUN] Không ghi file cache.');

            return;
        }

        if ($clear) {
            $layer->clearCache($groupOption !== '' ? $groupOption : null);
            $this->comment('Đã xóa cache tile cũ.');
        }

        $startedAt = microtime(true);
        $bar = $this->output->createProgressBar($totalTiles);
        $bar->start();

        foreach ($groups as $group) {
            for ($z = $minZoom; $z <= $maxZoom; $z++) {
                [$xMin, $yMin] = $this->lonLatToTile($minLng, $maxLat, $z);
                [$xMax, $yMax] = $this->lonLatToTile($maxLng, $minLat, $z);

                for ($x = $xMin; $x <= $xMax; $x++) {
                    for ($y = $yMin; $y <= $yMax; $y++) {
                        $layer->renderAndCacheTile($group, $z, $x, $y);
                        $bar->advance();
                    }
                }
            }
        }

        $bar->finish();
        $elapsed = round(microtime(true) - $startedAt, 2);
        $this->newLine();
        $this->info("Đã sinh xong {$totalTiles} tile cho lớp '{$layer->key()}' trong {$elapsed}s.");
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function lonLatToTile(float $lon, float $lat, int $z): array
    {
        $n = pow(2, $z);
        $x = (int) floor((($lon + 180.0) / 360.0) * $n);
        $latRad = deg2rad(max(-85.05112878, min(85.05112878, $lat)));
        $y = (int) floor((1.0 - log(tan($latRad) + 1.0 / cos($latRad)) / M_PI) / 2.0 * $n);

        return [max(0, $x), max(0, $y)];
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    private function resolveBoundingBox(string $bboxOption, string $provinceCode): ?array
    {
        if ($bboxOption !== '') {
            $parts = array_map('trim', explode(',', $bboxOption));
            if (count($parts) === 4 && collect($parts)->every(fn ($v) => is_numeric($v))) {
                return [(float) $parts[0], (float) $parts[1], (float) $parts[2], (float) $parts[3]];
            }

            return null;
        }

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

        return [round($minLat, 6), round($minLng, 6), round($maxLat, 6), round($maxLng, 6)];
    }
}
