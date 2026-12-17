<?php

namespace App\Services\MapTiles;

use App\Services\SatelliteAiTileService;

class SatelliteAiTileLayer implements MapTileLayerInterface
{
    public function __construct(
        private readonly SatelliteAiTileService $tileService
    ) {}

    public function key(): string
    {
        return 'satellite_ai';
    }

    public function label(): string
    {
        return 'Nhận diện Vệ tinh AI (Công trình, Ao hồ, Ruộng, Vườn)';
    }

    public function groups(): array
    {
        return array_keys(SatelliteAiTileService::SUPPORTED_LAYERS);
    }

    public function defaultMinZoom(): int
    {
        return 10;
    }

    public function defaultMaxZoom(): int
    {
        return 15;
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
