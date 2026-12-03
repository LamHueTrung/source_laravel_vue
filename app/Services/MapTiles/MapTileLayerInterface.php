<?php

namespace App\Services\MapTiles;

interface MapTileLayerInterface
{
    /**
     * Mã định danh duy nhất của lớp bản đồ (vd: song_kenh_rach, quy_hoach, giao_thong).
     */
    public function key(): string;

    /**
     * Tên hiển thị của lớp bản đồ.
     */
    public function label(): string;

    /**
     * Danh sách các sub-group cần pre-cache (vd: ['all']).
     *
     * @return array<int, string>
     */
    public function groups(): array;

    public function defaultMinZoom(): int;

    public function defaultMaxZoom(): int;

    /**
     * Render và lưu cache file tile PNG cho (group, z, x, y).
     */
    public function renderAndCacheTile(string $group, int $z, int $x, int $y): string;

    /**
     * Xóa cache tile của lớp bản đồ.
     */
    public function clearCache(?string $group = null): void;
}
