<?php

namespace App\Services\MapTiles;

use App\Services\VungDuaTileService;

class VungDuaTileLayer implements MapTileLayerInterface
{
    public function __construct(
        private readonly VungDuaTileService $tileService
    ) {}

    public function key(): string
    {
        return 'vung_dua';
    }

    public function label(): string
    {
        return 'Lớp vùng dừa Vĩnh Long';
    }

    public function groups(): array
    {
        return ['all'];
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
        return $this->tileService->getOrRenderTile($group, $z, $x, $y);
    }

    public function clearCache(?string $group = null): void
    {
        $this->tileService->clearCache();
    }
}
