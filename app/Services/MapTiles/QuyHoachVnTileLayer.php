<?php

namespace App\Services\MapTiles;

use App\Services\VinhLongGisTileService;

class QuyHoachVnTileLayer implements MapTileLayerInterface
{
    public function __construct(
        private readonly VinhLongGisTileService $tileService
    ) {}

    public function key(): string
    {
        return 'quyhoach_vn';
    }

    public function label(): string
    {
        return 'Quy hoạch chung (QuyHoachVN)';
    }

    public function groups(): array
    {
        return ['merged'];
    }

    public function defaultMinZoom(): int
    {
        return 10;
    }

    public function defaultMaxZoom(): int
    {
        return 14;
    }

    public function renderAndCacheTile(string $group, int $z, int $x, int $y): string
    {
        return (string) ($this->tileService->getOrFetchQuyHoachVnTile($z, $x, $y) ?? '');
    }

    public function clearCache(?string $group = null): void
    {
        $this->tileService->clearQuyHoachVnCache();
    }
}
