<?php

namespace App\Services\MapTiles;

use App\Services\VinhLongGisTileService;

class VinhLongGisBuildingsTileLayer implements MapTileLayerInterface
{
    public function __construct(
        private readonly VinhLongGisTileService $tileService
    ) {}

    public function key(): string
    {
        return 'gis_vinh_long';
    }

    public function label(): string
    {
        return 'Nhà cửa hiện trạng & GIS Vĩnh Long';
    }

    public function groups(): array
    {
        return ['buildings'];
    }

    public function defaultMinZoom(): int
    {
        return 8;
    }

    public function defaultMaxZoom(): int
    {
        return 14;
    }

    public function renderAndCacheTile(string $group, int $z, int $x, int $y): string
    {
        return $this->tileService->getOrRenderPngTile($group, $z, $x, $y);
    }

    public function clearCache(?string $group = null): void
    {
        $this->tileService->clearCache($group);
    }
}
