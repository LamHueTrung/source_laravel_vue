<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class VinhLongGisTileService
{
    private const LAYER_CONFIG = [
        'planning' => [
            'table' => 'gis_planning_zones',
            'min_zoom' => 10,
            'columns' => 'id, ma_quy_hoach, ten_khu_vuc, loai_quy_hoach, chi_gioi_xay_dung, don_vi_hanh_chinh, nam_phe_duyet',
        ],
        'roads-bridges' => [
            'table' => 'gis_roads_bridges',
            'min_zoom' => 10,
            'columns' => 'id, feature_type, ten_tuyen_cau, cap_duong, chieu_dai_m, be_rong_m',
        ],
        'buildings' => [
            'table' => 'gis_buildings',
            'min_zoom' => 14,
            'columns' => 'id, confidence, area_m2, height_m, building_class',
        ],
    ];

    public function supportsLayer(string $layer): bool
    {
        return isset(self::LAYER_CONFIG[$layer]);
    }

    public function getVectorTile(string $layer, int $z, int $x, int $y): string
    {
        if (! $this->supportsLayer($layer)) {
            throw new InvalidArgumentException("Layer MVT không hợp lệ: {$layer}");
        }

        $config = self::LAYER_CONFIG[$layer];
        if ($z < $config['min_zoom']) {
            return '';
        }

        $conn = DB::connection('gis_pgsql');
        if ($conn->getDriverName() !== 'pgsql') {
            return '';
        }

        $cacheKey = "vinh_long_mvt:{$layer}:{$z}:{$x}:{$y}";

        return (string) Cache::remember($cacheKey, now()->addMinutes(10), function () use ($conn, $layer, $config, $z, $x, $y): string {
            $table = $config['table'];
            $cols = $config['columns'];

            $sql = "
                WITH bounds AS (
                    SELECT ST_TileEnvelope(?, ?, ?) AS geom_3857
                ),
                mvtgeom AS (
                    SELECT
                        {$cols},
                        ST_AsMVTGeom(
                            ST_Transform(t.geom, 3857),
                            bounds.geom_3857,
                            4096,
                            64,
                            true
                        ) AS geom
                    FROM {$table} t, bounds
                    WHERE t.geom IS NOT NULL
                      AND ST_Intersects(t.geom, ST_Transform(bounds.geom_3857, 4326))
                )
                SELECT ST_AsMVT(mvtgeom.*, ?, 4096, 'geom') AS mvt
                FROM mvtgeom
                WHERE geom IS NOT NULL
            ";

            $row = $conn->selectOne($sql, [$z, $x, $y, $layer]);
            if (! $row || empty($row->mvt)) {
                return '';
            }

            return is_resource($row->mvt) ? (string) stream_get_contents($row->mvt) : (string) $row->mvt;
        });
    }
}
