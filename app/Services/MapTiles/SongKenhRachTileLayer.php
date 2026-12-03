<?php

namespace App\Services\MapTiles;

use App\Services\SongKenhRachTileService;

class SongKenhRachTileLayer implements MapTileLayerInterface
{
    public function __construct(
        private readonly SongKenhRachTileService $tileService
    ) {}

    public function key(): string
    {
        return 'song_kenh_rach';
    }

    public function label(): string
    {
        return 'Lớp sông, kênh rạch';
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
