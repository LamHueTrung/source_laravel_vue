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

    public function identifyFeature(float $lat, float $lng, int $zoom = 14, array $layers = []): ?array
    {
        $conn = DB::connection('gis_pgsql');
        if ($conn->getDriverName() !== 'pgsql') {
            return null;
        }

        $priority = ['bridge-loads', 'retail-pois', 'roads-bridges', 'buildings', 'planning'];
        $targetLayers = empty($layers)
            ? $priority
            : array_values(array_intersect($priority, $layers));

        if (empty($targetLayers)) {
            return null;
        }

        // Bán kính tìm kiếm (mét) theo mức zoom
        $radiusMeters = $zoom >= 16 ? 20.0 : ($zoom >= 14 ? 45.0 : ($zoom >= 12 ? 150.0 : 400.0));
        $radiusDeg = $radiusMeters / 111000.0;

        foreach ($targetLayers as $layer) {
            if (! isset(self::DETAIL_TABLES[$layer])) {
                continue;
            }
            $cfg = self::DETAIL_TABLES[$layer];
            $table = $cfg['table'];
            $cols = implode(', ', array_map(static fn (string $c): string => "t.{$c}", $cfg['columns']));

            // 1. Ưu tiên kiểm tra điểm nằm trực tiếp bên trong polygon
            $row = null;
            if (in_array($layer, ['buildings', 'planning'], true)) {
                $row = $conn->selectOne(
                    "
                    SELECT {$cols}
                    FROM {$table} t
                    WHERE t.geom IS NOT NULL
                      AND t.geom && ST_SetSRID(ST_MakePoint(?, ?), 4326)
                      AND ST_Intersects(t.geom, ST_SetSRID(ST_MakePoint(?, ?), 4326))
                    LIMIT 1
                    ",
                    [$lng, $lat, $lng, $lat]
                );
            }

            // 2. Fallback: tìm đối tượng gần nhất trong bán kính động theo mức zoom
            if (! $row) {
                $row = $conn->selectOne(
                    "
                    SELECT {$cols}
                    FROM {$table} t
                    WHERE t.geom IS NOT NULL
                      AND t.geom && ST_Expand(ST_SetSRID(ST_MakePoint(?, ?), 4326), ?)
                      AND ST_DWithin(t.geom::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)
                    ORDER BY ST_Distance(t.geom, ST_SetSRID(ST_MakePoint(?, ?), 4326)) ASC
                    LIMIT 1
                    ",
                    [$lng, $lat, $radiusDeg, $lng, $lat, $radiusMeters, $lng, $lat]
                );
            }

            if ($row) {
                return $this->formatIdentifyResult($layer, (array) $row);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function formatIdentifyResult(string $layer, array $row): array
    {
        if (isset($row['properties']) && is_string($row['properties'])) {
            $row['properties'] = json_decode($row['properties'], true);
        }

        $details = [];
        $title = 'Đối tượng GIS';
        $subtitle = '';
        $description = '';

        if ($layer === 'buildings') {
            $classMap = [
                'residential' => 'Nhà ở dân cư',
                'commercial' => 'Thương mại / Dịch vụ',
                'industrial' => 'Công nghiệp / Nhà xưởng',
                'school' => 'Trường học',
                'hospital' => 'Cơ sở y tế',
                'religious' => 'Cơ sở tôn giáo',
                'civic' => 'Công trình công cộng',
            ];
            $rawClass = (string) ($row['building_class'] ?? '');
            $classLabel = $classMap[strtolower($rawClass)] ?? ($rawClass !== '' ? $rawClass : 'Công trình / Nhà ở');
            $title = 'Nhà cửa hiện trạng #'.$row['id'];
            $subtitle = $classLabel;

            $area = isset($row['area_m2']) ? round((float) $row['area_m2'], 1) : null;
            $height = isset($row['height_m']) ? round((float) $row['height_m'], 1) : null;
            $conf = isset($row['confidence']) ? round((float) $row['confidence'] * 100, 1) : null;

            $descParts = [];
            if ($area !== null) {
                $descParts[] = "Diện tích: {$area} m²";
                $details[] = ['label' => 'Diện tích sàn', 'value' => "{$area} m²"];
            }
            if ($height !== null) {
                $descParts[] = "Chiều cao: {$height} m";
                $details[] = ['label' => 'Chiều cao ước tính', 'value' => "{$height} m"];
            }
            if ($conf !== null) {
                $details[] = ['label' => 'Độ tin cậy', 'value' => "{$conf}%"];
            }
            $details[] = ['label' => 'Phân loại', 'value' => $classLabel];
            if (! empty($row['source'])) {
                $details[] = ['label' => 'Nguồn dữ liệu', 'value' => (string) $row['source']];
            }
            $description = implode(' • ', $descParts);
        } elseif ($layer === 'planning') {
            $title = (string) ($row['ten_khu_vuc'] ?: ($row['ma_quy_hoach'] ?: 'Khu vực quy hoạch #'.$row['id']));
            $subtitle = 'Quy hoạch & Chỉ giới';
            if (! empty($row['loai_quy_hoach'])) {
                $details[] = ['label' => 'Loại quy hoạch', 'value' => (string) $row['loai_quy_hoach']];
            }
            if (! empty($row['chi_gioi_xay_dung'])) {
                $details[] = ['label' => 'Chỉ giới xây dựng', 'value' => (string) $row['chi_gioi_xay_dung']];
            }
            if (! empty($row['don_vi_hanh_chinh'])) {
                $details[] = ['label' => 'Đơn vị hành chính', 'value' => (string) $row['don_vi_hanh_chinh']];
            }
            if (! empty($row['nam_phe_duyet'])) {
                $details[] = ['label' => 'Năm phê duyệt', 'value' => (string) $row['nam_phe_duyet']];
            }
            $description = (string) ($row['loai_quy_hoach'] ?? '');
        } elseif ($layer === 'roads-bridges') {
            $isBridge = ($row['feature_type'] ?? '') === 'bridge';
            $title = (string) ($row['ten_tuyen_cau'] ?: ($isBridge ? 'Cầu #'.$row['id'] : 'Tuyến đường #'.$row['id']));
            $subtitle = $isBridge ? 'Cầu mới' : 'Đường lộ';
            if (! empty($row['cap_duong'])) {
                $details[] = ['label' => 'Cấp đường', 'value' => (string) $row['cap_duong']];
            }
            if (! empty($row['chieu_dai_m'])) {
                $details[] = ['label' => 'Chiều dài', 'value' => round((float) $row['chieu_dai_m'], 1).' m'];
            }
            if (! empty($row['be_rong_m'])) {
                $details[] = ['label' => 'Bề rộng', 'value' => round((float) $row['be_rong_m'], 1).' m'];
            }
        } elseif ($layer === 'bridge-loads') {
            $title = (string) ($row['ten_cau'] ?: 'Cầu #'.$row['id']);
            $subtitle = 'Tải trọng & Tĩnh không cầu';
            if (isset($row['tai_trong_tan'])) {
                $details[] = ['label' => 'Tải trọng', 'value' => $row['tai_trong_tan'].' tấn'];
            }
            if (isset($row['tinh_khong_ngang_m'])) {
                $details[] = ['label' => 'Tĩnh không ngang', 'value' => $row['tinh_khong_ngang_m'].' m'];
            }
            if (isset($row['tinh_khong_cao_m'])) {
                $details[] = ['label' => 'Tĩnh không cao', 'value' => $row['tinh_khong_cao_m'].' m'];
            }
            if (! empty($row['tuyen_duong_song'])) {
                $details[] = ['label' => 'Tuyến đường / sông', 'value' => (string) $row['tuyen_duong_song']];
            }
            if (! empty($row['van_ban_cong_bo'])) {
                $details[] = ['label' => 'Văn bản công bố', 'value' => (string) $row['van_ban_cong_bo']];
            }
        } elseif ($layer === 'retail-pois') {
            $title = (string) ($row['ten_cua_hang'] ?: 'Điểm bán lẻ #'.$row['id']);
            $subtitle = (string) ($row['loai_hinh'] ?: 'Tạp hóa & Điểm bán lẻ');
            if (! empty($row['dia_chi_day_du'])) {
                $details[] = ['label' => 'Địa chỉ', 'value' => (string) $row['dia_chi_day_du']];
            }
            if (! empty($row['dien_thoai'])) {
                $details[] = ['label' => 'Điện thoại', 'value' => (string) $row['dien_thoai']];
            }
            if (! empty($row['ma_so_thue'])) {
                $details[] = ['label' => 'Mã số thuế', 'value' => (string) $row['ma_so_thue']];
            }
        }

        return [
            'layer' => $layer,
            'id' => $row['id'] ?? null,
            'title' => $title,
            'subtitle' => $subtitle,
            'description' => $description,
            'details' => $details,
            'properties' => $row,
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
