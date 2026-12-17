<?php

namespace App\Services\MapTiles;

use Illuminate\Contracts\Container\Container;

class MapTileRegistry
{
    /**
     * Danh sách các lớp bản đồ hỗ trợ pre-cache tile.
     * Khi thêm lớp mới (vd: quy_hoach, giao_thong...), chỉ cần implement MapTileLayerInterface
     * và khai báo class vào mảng này.
     *
     * @var array<int, class-string<MapTileLayerInterface>>
     */
    private array $layerClasses = [
        SongKenhRachTileLayer::class,
        VungDuaTileLayer::class,
        VinhLongGisBuildingsTileLayer::class,
        QuyHoachVnTileLayer::class,
        HimawariTileLayer::class,
        SatelliteAiTileLayer::class,
    ];

    public function __construct(
        private readonly Container $container
    ) {}

    /**
     * @return array<string, MapTileLayerInterface>
     */
    public function all(): array
    {
        $resolved = [];
        foreach ($this->layerClasses as $class) {
            /** @var MapTileLayerInterface $instance */
            $instance = $this->container->make($class);
            $resolved[$instance->key()] = $instance;
        }

        return $resolved;
    }

    public function get(string $key): ?MapTileLayerInterface
    {
        return $this->all()[$key] ?? null;
    }
}
