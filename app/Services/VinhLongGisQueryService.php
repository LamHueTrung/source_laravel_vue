<?php

namespace App\Services;

use App\Models\Gis\GisSyncLog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class VinhLongGisQueryService
{
    private const DETAIL_TABLES = [
        'planning' => [
            'table' => 'gis_planning_zones',
            'columns' => ['id', 'source', 'external_id', 'ma_quy_hoach', 'ten_khu_vuc', 'loai_quy_hoach', 'chi_gioi_xay_dung', 'don_vi_hanh_chinh', 'nam_phe_duyet', 'properties', 'updated_at'],
        ],
        'roads-bridges' => [
            'table' => 'gis_roads_bridges',
            'columns' => ['id', 'source', 'external_id', 'feature_type', 'ten_tuyen_cau', 'cap_duong', 'chieu_dai_m', 'be_rong_m', 'properties', 'updated_at'],
        ],
        'bridge-loads' => [
            'table' => 'gis_bridge_loads',
            'columns' => ['id', 'source', 'external_id', 'bridge_id', 'ten_cau', 'tuyen_duong_song', 'tai_trong_tan', 'tinh_khong_ngang_m', 'tinh_khong_cao_m', 'van_ban_cong_bo', 'ngay_cong_bo', 'spatial_match_distance_m', 'properties', 'updated_at'],
        ],
        'buildings' => [
            'table' => 'gis_buildings',
            'columns' => ['id', 'source', 'external_id', 'confidence', 'area_m2', 'height_m', 'building_class', 'properties', 'updated_at'],
        ],
        'retail-pois' => [
            'table' => 'gis_retail_pois',
            'columns' => ['id', 'source', 'external_id', 'ten_cua_hang', 'loai_hinh', 'ma_so_thue', 'dia_chi_day_du', 'ap_khom', 'xa_phuong', 'huyen_thi', 'dien_thoai', 'properties', 'updated_at'],
        ],
    ];

    /**
     * @return array{type: string, features: array<int, array<string, mixed>>}
     */
    public function getBridgeLoadsGeoJson(array $filters): array
    {
        $conn = DB::connection('gis_pgsql');
        if ($conn->getDriverName() !== 'pgsql') {
            return ['type' => 'FeatureCollection', 'features' => []];
        }

        $query = $conn->table('gis_bridge_loads as bl')
            ->leftJoin('gis_roads_bridges as rb', 'rb.id', '=', 'bl.bridge_id')
            ->select([
                'bl.id',
                'bl.bridge_id',
                'bl.ten_cau',
                'bl.tuyen_duong_song',
                'bl.tai_trong_tan',
                'bl.tinh_khong_ngang_m',
                'bl.tinh_khong_cao_m',
                'bl.van_ban_cong_bo',
                'bl.ngay_cong_bo',
                'bl.spatial_match_distance_m',
                'rb.ten_tuyen_cau as matched_bridge_name',
                DB::raw('ST_AsGeoJSON(bl.geom) as geom_json'),
            ])
            ->whereNotNull('bl.geom');

        if (! empty($filters['bbox'])) {
            [$minLng, $minLat, $maxLng, $maxLat] = $filters['bbox'];
            $query->whereRaw(
                'ST_Intersects(bl.geom, ST_MakeEnvelope(?, ?, ?, ?, 4326))',
                [$minLng, $minLat, $maxLng, $maxLat]
            );
        }

        if (isset($filters['max_load_ton'])) {
            $query->where('bl.tai_trong_tan', '<=', (float) $filters['max_load_ton']);
        }

        if (! empty($filters['q'])) {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('bl.ten_cau', 'ilike', $term)
                    ->orWhere('bl.tuyen_duong_song', 'ilike', $term);
            });
        }

        $limit = min(max((int) ($filters['limit'] ?? 500), 1), 2000);
        $rows = $query->limit($limit)->get();

        return $this->toFeatureCollection($rows);
    }

    /**
     * @return array{type: string, features: array<int, array<string, mixed>>}
     */
    public function getRetailPoisGeoJson(array $filters): array
    {
        $conn = DB::connection('gis_pgsql');
        if ($conn->getDriverName() !== 'pgsql') {
            return ['type' => 'FeatureCollection', 'features' => []];
        }

        $query = $conn->table('gis_retail_pois')
            ->select([
                'id',
                'source',
                'ten_cua_hang',
                'loai_hinh',
                'ma_so_thue',
                'dia_chi_day_du',
                'ap_khom',
                'xa_phuong',
                'huyen_thi',
                'dien_thoai',
                DB::raw('ST_AsGeoJSON(geom) as geom_json'),
            ])
            ->whereNotNull('geom');

        if (! empty($filters['bbox'])) {
            [$minLng, $minLat, $maxLng, $maxLat] = $filters['bbox'];
            $query->whereRaw(
                'ST_Intersects(geom, ST_MakeEnvelope(?, ?, ?, ?, 4326))',
                [$minLng, $minLat, $maxLng, $maxLat]
            );
        }

        if (! empty($filters['loai_hinh'])) {
            $query->where('loai_hinh', (string) $filters['loai_hinh']);
        }

        if (! empty($filters['huyen_thi'])) {
            $query->where('huyen_thi', 'ilike', '%'.trim((string) $filters['huyen_thi']).'%');
        }

        if (! empty($filters['q'])) {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('ten_cua_hang', 'ilike', $term)
                    ->orWhere('dia_chi_day_du', 'ilike', $term);
            });
        }

        $limit = min(max((int) ($filters['limit'] ?? 500), 1), 2000);
        $rows = $query->limit($limit)->get();

        return $this->toFeatureCollection($rows);
    }

    public function getFeatureDetail(string $layer, int $id): ?array
    {
        if (! isset(self::DETAIL_TABLES[$layer])) {
            throw new InvalidArgumentException("Layer không hợp lệ: {$layer}");
        }

        $conn = DB::connection('gis_pgsql');
        $cfg = self::DETAIL_TABLES[$layer];
        $cols = $cfg['columns'];
        if ($conn->getDriverName() === 'pgsql') {
            $cols[] = DB::raw('ST_AsGeoJSON(geom) as geom_json');
        }

        $row = $conn->table($cfg['table'])->select($cols)->where('id', $id)->first();
        if (! $row) {
            return null;
        }

        $arr = (array) $row;
        $geom = isset($arr['geom_json']) ? json_decode((string) $arr['geom_json'], true) : null;
        unset($arr['geom_json']);

        if (isset($arr['properties']) && is_string($arr['properties'])) {
            $arr['properties'] = json_decode($arr['properties'], true);
        }

        return [
            'layer' => $layer,
            'properties' => $arr,
            'geometry' => $geom,
        ];
    }

    public function getSyncLogs(int $limit = 20): array
    {
        return GisSyncLog::query()
            ->select([
                'id',
                'layer_name',
                'source',
                'status',
                'fetched_count',
                'upserted_count',
                'duration_ms',
                'error_message',
                'meta',
                'started_at',
                'finished_at',
            ])
            ->orderByDesc('id')
            ->limit(min(max($limit, 1), 100))
            ->get()
            ->toArray();
    }

    /**
     * @param  iterable<int, object>  $rows
     * @return array{type: string, features: array<int, array<string, mixed>>}
     */
    private function toFeatureCollection(iterable $rows): array
    {
        $features = [];
        foreach ($rows as $row) {
            $arr = (array) $row;
            $geomJson = $arr['geom_json'] ?? null;
            unset($arr['geom_json']);

            $geometry = is_string($geomJson) ? json_decode($geomJson, true) : null;
            if (! $geometry) {
                continue;
            }

            $features[] = [
                'type' => 'Feature',
                'id' => $arr['id'] ?? null,
                'geometry' => $geometry,
                'properties' => $arr,
            ];
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];
    }
}
