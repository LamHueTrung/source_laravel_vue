<?php

namespace App\Services\MapTiles;

use App\Services\VinhLongGisTileService;

class HimawariTileLayer implements MapTileLayerInterface
{
    public function __construct(
        private readonly VinhLongGisTileService $tileService
    ) {}

    public function key(): string
    {
        return 'himawari';
    }

    public function label(): string
    {
        return 'Vệ tinh mây Himawari (Thời tiết)';
    }

    public function groups(): array
    {
        return ['latest'];
    }

    public function defaultMinZoom(): int
    {
        return 5;
    }

    public function defaultMaxZoom(): int
    {
        return 7;
    }

    public function renderAndCacheTile(string $group, int $z, int $x, int $y): string
    {
        return (string) ($this->tileService->getOrFetchHimawariTile($z, $x, $y) ?? '');
    }

    public function clearCache(?string $group = null): void
    {
        $this->tileService->clearHimawariCache();
    }
}
