<?php

namespace App\Console\Commands;

use App\Services\MapTiles\MapTileCacheManagerService;
use Illuminate\Console\Command;

class PrecacheMapTilesCommand extends Command
{
    protected $signature = 'map-tiles:precache
        {layer : Mã lớp bản đồ cần sinh cache}
        {--province=86 : Mã tỉnh}
        {--min-zoom= : Min zoom}
        {--max-zoom= : Max zoom}
        {--clear : Xóa cache cũ trước khi sinh lại}';

    protected $description = 'Sinh trước (pre-cache) tile PNG bản đồ trong tiến trình nền độc lập.';

    public function handle(MapTileCacheManagerService $service): int
    {
        $layer = (string) $this->argument('layer');
        $options = [
            'province_code' => (string) $this->option('province'),
            'clear' => (bool) $this->option('clear'),
        ];

        if ($this->option('min-zoom') !== null && $this->option('min-zoom') !== '') {
            $options['min_zoom'] = (int) $this->option('min-zoom');
        }
        if ($this->option('max-zoom') !== null && $this->option('max-zoom') !== '') {
            $options['max_zoom'] = (int) $this->option('max-zoom');
        }

        $result = $service->precacheLayer($layer, $options);
        $this->info($result['message'] ?? 'Done.');

        return ($result['success'] ?? false) ? self::SUCCESS : self::FAILURE;
    }
}
