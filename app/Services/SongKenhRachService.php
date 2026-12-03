<?php

namespace App\Services;

use App\Models\SongKenhRach;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class SongKenhRachService
{
    public const LOAI_THUY_HE = ['song', 'kenh', 'rach', 'muong', 'ho_ao', 'khac'];

    public const CAP_QUAN_LY = ['trung_uong', 'tinh', 'huyen', 'xa', 'noi_dong'];

    public const TRANG_THAI = ['binh_thuong', 'boi_lang', 'o_nhiem', 'dang_nao_vet'];

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $safePerPage = max(1, min($perPage, 100));
        $keyword = trim((string) ($filters['keyword'] ?? $filters['search'] ?? ''));
        $loai = trim((string) ($filters['loai_thuy_he'] ?? ''));
        $trangThai = trim((string) ($filters['trang_thai'] ?? ''));
        $geometryType = trim((string) ($filters['geometry_type'] ?? ''));
        $provinceCode = trim((string) ($filters['province_code'] ?? ''));
        $hasPolygon = $filters['has_polygon'] ?? null;

        return SongKenhRach::query()
            ->select([
                'id',
                'osm_uid',
                'ma_tuyen',
                'ten_tuyen',
                'loai_thuy_he',
                'cap_quan_ly',
                'province_code',
                'chieu_dai_m',
                'be_rong_m',
                'dien_tich_m2',
                'trang_thai',
                'geometry_type',
                'toado',
                'ghi_chu',
                'created_at',
                'updated_at',
                DB::raw("CASE WHEN polygon IS NOT NULL AND polygon <> '' THEN 1 ELSE 0 END AS has_polygon"),
            ])
            ->when($keyword !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('ma_tuyen', 'like', "%{$keyword}%")
                ->orWhere('ten_tuyen', 'like', "%{$keyword}%")
                ->orWhere('osm_uid', 'like', "%{$keyword}%")))
            ->when($loai !== '', fn ($q) => $q->where('loai_thuy_he', $loai))
            ->when($trangThai !== '', fn ($q) => $q->where('trang_thai', $trangThai))
            ->when($geometryType !== '', fn ($q) => $q->where('geometry_type', $geometryType))
            ->when($provinceCode !== '', fn ($q) => $q->where('province_code', $provinceCode))
            ->when($hasPolygon === '1' || $hasPolygon === true, fn ($q) => $q->whereNotNull('polygon')->where('polygon', '<>', ''))
            ->when($hasPolygon === '0' || $hasPolygon === false, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('polygon')->orWhere('polygon', '')))
            ->orderByDesc('id')
            ->paginate($safePerPage);
    }

    public function getMapLayer(array $filters = []): Collection
    {
        $loaiRaw = trim((string) ($filters['loai_thuy_he'] ?? ''));
        $loaiList = $loaiRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $loaiRaw))))
            : [];
        $geometryType = trim((string) ($filters['geometry_type'] ?? ''));
        $provinceCode = trim((string) ($filters['province_code'] ?? ''));
        $bboxRaw = trim((string) ($filters['bbox'] ?? ''));
        $zoom = isset($filters['zoom']) && is_numeric($filters['zoom']) ? (int) round((float) $filters['zoom']) : null;
        $limit = max(1, min((int) ($filters['limit'] ?? 500), 2000));

        // Áp dụng mức chi tiết theo độ zoom (khái quát -> chi tiết)
        if ($zoom !== null) {
            if ($zoom < 11) {
                // Mức khái quát: ưu tiên sông chính
                $loaiList = array_values(array_intersect($loaiList ?: self::LOAI_THUY_HE, ['song']));
                if (empty($loaiList)) {
                    return collect();
                }
            } elseif ($zoom < 13) {
                // Mức trung bình: sông + kênh
                $loaiList = array_values(array_intersect($loaiList ?: self::LOAI_THUY_HE, ['song', 'kenh']));
                if (empty($loaiList)) {
                    return collect();
                }
            }
        }

        $bbox = null;
        if ($bboxRaw !== '') {
            $parts = array_map('trim', explode(',', $bboxRaw));
            if (count($parts) === 4 && collect($parts)->every(fn ($v) => is_numeric($v))) {
                $bbox = [
                    'minLng' => (float) $parts[0],
                    'minLat' => (float) $parts[1],
                    'maxLng' => (float) $parts[2],
                    'maxLat' => (float) $parts[3],
                ];
            }
        }

        $rows = SongKenhRach::query()
            ->select([
                'id',
                'ma_tuyen',
                'ten_tuyen',
                'loai_thuy_he',
                'trang_thai',
                'geometry_type',
                'toado',
                'polygon',
            ])
            ->whereNotNull('polygon')
            ->where('polygon', '<>', '')
            ->when(count($loaiList) === 1, fn ($q) => $q->where('loai_thuy_he', $loaiList[0]))
            ->when(count($loaiList) > 1, fn ($q) => $q->whereIn('loai_thuy_he', $loaiList))
            ->when($geometryType !== '', fn ($q) => $q->where('geometry_type', $geometryType))
            ->when($provinceCode !== '', fn ($q) => $q->where('province_code', $provinceCode))
            ->orderBy('id')
            ->limit($bbox ? 2000 : $limit)
            ->get();

        if (! $bbox) {
            return $rows;
        }

        // Lọc theo bbox (nới nhẹ tùy theo mức zoom để không cắt sót tuyến dài cắt ngang tile)
        $pad = $zoom !== null && $zoom >= 13 ? 0.01 : 0.025;
        $minLng = $bbox['minLng'] - $pad;
        $maxLng = $bbox['maxLng'] + $pad;
        $minLat = $bbox['minLat'] - $pad;
        $maxLat = $bbox['maxLat'] + $pad;

        return $rows->filter(function (SongKenhRach $row) use ($minLng, $maxLng, $minLat, $maxLat): bool {
            [$lat, $lng] = $this->splitToado($row->toado);
            if ($lat === null || $lng === null) {
                return true;
            }

            return $lat >= $minLat && $lat <= $maxLat && $lng >= $minLng && $lng <= $maxLng;
        })->take($limit)->values();
    }

    /**
     * Xác định sông/kênh rạch tại tọa độ click (lat, lng).
     */
    public function identifyByPoint(float $lat, float $lng, ?int $zoom = null): ?array
    {
        $loaiList = self::LOAI_THUY_HE;
        if ($zoom !== null) {
            if ($zoom < 11) {
                $loaiList = ['song'];
            } elseif ($zoom < 13) {
                $loaiList = ['song', 'kenh'];
            }
        }

        // Độ dung sai click cho LineString (độ) phụ thuộc mức zoom
        $toleranceDeg = match (true) {
            $zoom !== null && $zoom >= 15 => 0.0005,
            $zoom !== null && $zoom >= 13 => 0.0012,
            $zoom !== null && $zoom >= 11 => 0.0025,
            default => 0.005,
        };

        $rows = SongKenhRach::query()
            ->select([
                'id',
                'ma_tuyen',
                'ten_tuyen',
                'loai_thuy_he',
                'cap_quan_ly',
                'chieu_dai_m',
                'be_rong_m',
                'dien_tich_m2',
                'trang_thai',
                'geometry_type',
                'toado',
                'ghi_chu',
                'polygon',
            ])
            ->whereIn('loai_thuy_he', $loaiList)
            ->whereNotNull('polygon')
            ->where('polygon', '<>', '')
            ->get();

        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->polygon, true);
            if (! is_array($decoded)) {
                continue;
            }

            if ($this->geoJsonContainsPoint($decoded, $lng, $lat, $toleranceDeg)) {
                $data = $row->toArray();
                unset($data['polygon']);

                return $data;
            }
        }

        return null;
    }

    private function geoJsonContainsPoint(array $geojson, float $lng, float $lat, float $toleranceDeg): bool
    {
        $type = $geojson['type'] ?? '';
        if ($type === 'FeatureCollection') {
            foreach ($geojson['features'] ?? [] as $feature) {
                if (is_array($feature) && $this->geoJsonContainsPoint($feature, $lng, $lat, $toleranceDeg)) {
                    return true;
                }
            }

            return false;
        }
        if ($type === 'Feature') {
            return is_array($geojson['geometry'] ?? null)
                && $this->geoJsonContainsPoint($geojson['geometry'], $lng, $lat, $toleranceDeg);
        }

        $coords = $geojson['coordinates'] ?? [];
        if ($type === 'Polygon') {
            return $this->polygonContainsPoint($coords, $lng, $lat);
        }
        if ($type === 'MultiPolygon') {
            foreach ($coords as $poly) {
                if (is_array($poly) && $this->polygonContainsPoint($poly, $lng, $lat)) {
                    return true;
                }
            }

            return false;
        }
        if ($type === 'LineString') {
            return $this->lineNearPoint($coords, $lng, $lat, $toleranceDeg);
        }
        if ($type === 'MultiLineString') {
            foreach ($coords as $line) {
                if (is_array($line) && $this->lineNearPoint($line, $lng, $lat, $toleranceDeg)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function polygonContainsPoint(array $rings, float $lng, float $lat): bool
    {
        if (empty($rings[0]) || ! is_array($rings[0])) {
            return false;
        }
        if (! $this->ringContainsPoint($rings[0], $lng, $lat)) {
            return false;
        }
        // Kiểm tra điểm có nằm trong lỗ (inner ring) không
        $ringCount = count($rings);
        for ($i = 1; $i < $ringCount; $i++) {
            if (is_array($rings[$i]) && $this->ringContainsPoint($rings[$i], $lng, $lat)) {
                return false;
            }
        }

        return true;
    }

    private function ringContainsPoint(array $ring, float $x, float $y): bool
    {
        $n = count($ring);
        if ($n < 3) {
            return false;
        }

        $inside = false;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            if (! isset($ring[$i][0], $ring[$i][1], $ring[$j][0], $ring[$j][1])) {
                continue;
            }
            $xi = (float) $ring[$i][0];
            $yi = (float) $ring[$i][1];
            $xj = (float) $ring[$j][0];
            $yj = (float) $ring[$j][1];

            $intersect = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi);
            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    private function lineNearPoint(array $coords, float $px, float $py, float $tolerance): bool
    {
        $tolSq = $tolerance * $tolerance;
        $n = count($coords);
        for ($i = 0; $i < $n - 1; $i++) {
            if (! isset($coords[$i][0], $coords[$i][1], $coords[$i + 1][0], $coords[$i + 1][1])) {
                continue;
            }
            $x1 = (float) $coords[$i][0];
            $y1 = (float) $coords[$i][1];
            $x2 = (float) $coords[$i + 1][0];
            $y2 = (float) $coords[$i + 1][1];

            $dx = $x2 - $x1;
            $dy = $y2 - $y1;
            $lenSq = $dx * $dx + $dy * $dy;
            $t = $lenSq > 0 ? max(0.0, min(1.0, (($px - $x1) * $dx + ($py - $y1) * $dy) / $lenSq)) : 0.0;
            $projX = $x1 + $t * $dx;
            $projY = $y1 + $t * $dy;
            $distSq = ($px - $projX) * ($px - $projX) + ($py - $projY) * ($py - $projY);
            if ($distSq <= $tolSq) {
                return true;
            }
        }

        return false;
    }

    public function getDetail(int $id): ?array
    {
        $item = SongKenhRach::query()
            ->select([
                'id',
                'osm_uid',
                'ma_tuyen',
                'ten_tuyen',
                'loai_thuy_he',
                'cap_quan_ly',
                'province_code',
                'chieu_dai_m',
                'be_rong_m',
                'dien_tich_m2',
                'trang_thai',
                'geometry_type',
                'polygon',
                'toado',
                'osm_tags',
                'ghi_chu',
                'created_at',
                'updated_at',
            ])
            ->find($id);

        if (! $item) {
            return null;
        }

        $data = $item->toArray();
        [$lat, $lng] = $this->splitToado($item->toado);
        $data['lat'] = $lat;
        $data['lng'] = $lng;

        return $data;
    }

    public function create(array $payload, ?int $actorId = null): array
    {
        $validator = $this->makeValidator($payload);
        if ($validator->fails()) {
            return [
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ];
        }

        $data = $this->prepareData($validator->validated(), $actorId, true);
        $model = SongKenhRach::query()->create($data);

        return [
            'success' => true,
            'message' => 'Thêm mới sông, kênh rạch thành công.',
            'data' => $this->getDetail($model->id),
        ];
    }

    public function update(int $id, array $payload, ?int $actorId = null): array
    {
        $model = SongKenhRach::query()->select(['id'])->find($id);
        if (! $model) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy dữ liệu sông, kênh rạch.',
            ];
        }

        $validator = $this->makeValidator($payload, $id);
        if ($validator->fails()) {
            return [
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ];
        }

        $data = $this->prepareData($validator->validated(), $actorId, false);
        $model->update($data);

        return [
            'success' => true,
            'message' => 'Cập nhật sông, kênh rạch thành công.',
            'data' => $this->getDetail($model->id),
        ];
    }

    public function delete(int $id): array
    {
        $model = SongKenhRach::query()->select(['id', 'ma_tuyen', 'ten_tuyen'])->find($id);
        if (! $model) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy dữ liệu sông, kênh rạch.',
            ];
        }

        $model->delete();

        return [
            'success' => true,
            'message' => 'Xóa sông, kênh rạch thành công.',
        ];
    }

    private function makeValidator(array $payload, ?int $ignoreId = null)
    {
        $maTuyenUnique = Rule::unique('song_kenh_rachs', 'ma_tuyen');
        if ($ignoreId !== null) {
            $maTuyenUnique = $maTuyenUnique->ignore($ignoreId);
        }

        return Validator::make($payload, [
            'ma_tuyen' => ['required', 'string', 'max:60', $maTuyenUnique],
            'ten_tuyen' => ['required', 'string', 'max:255'],
            'loai_thuy_he' => ['required', Rule::in(self::LOAI_THUY_HE)],
            'cap_quan_ly' => ['nullable', Rule::in(self::CAP_QUAN_LY)],
            'province_code' => ['nullable', 'string', 'max:50'],
            'chieu_dai_m' => ['nullable', 'numeric', 'min:0'],
            'be_rong_m' => ['nullable', 'numeric', 'min:0'],
            'dien_tich_m2' => ['nullable', 'numeric', 'min:0'],
            'trang_thai' => ['required', Rule::in(self::TRANG_THAI)],
            'polygon' => ['nullable'],
            'toado' => ['nullable', 'string', 'max:255'],
            'ghi_chu' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function prepareData(array $validated, ?int $actorId, bool $isCreate): array
    {
        $polygonRaw = $validated['polygon'] ?? null;
        $polygonStr = null;
        $geometryType = null;

        if (is_array($polygonRaw)) {
            $polygonStr = json_encode($polygonRaw, JSON_UNESCAPED_UNICODE);
            $geometryType = $this->detectGeometryType($polygonRaw);
        } elseif (is_string($polygonRaw) && trim($polygonRaw) !== '') {
            $polygonStr = trim($polygonRaw);
            $decoded = json_decode($polygonStr, true);
            if (is_array($decoded)) {
                $geometryType = $this->detectGeometryType($decoded);
            }
        }

        $validated['polygon'] = $polygonStr;
        $validated['geometry_type'] = $geometryType;

        if ($isCreate) {
            $validated['created_by'] = $actorId;
        }
        $validated['updated_by'] = $actorId;

        return $validated;
    }

    private function detectGeometryType(array $geojson): ?string
    {
        if (($geojson['type'] ?? null) === 'FeatureCollection') {
            return $geojson['features'][0]['geometry']['type'] ?? null;
        }
        if (($geojson['type'] ?? null) === 'Feature') {
            return $geojson['geometry']['type'] ?? null;
        }

        return $geojson['type'] ?? null;
    }

    private function splitToado(?string $toado): array
    {
        if (! $toado || ! str_contains($toado, ',')) {
            return [null, null];
        }
        $parts = array_map('trim', explode(',', $toado, 2));

        return [
            is_numeric($parts[0]) ? (float) $parts[0] : null,
            isset($parts[1]) && is_numeric($parts[1]) ? (float) $parts[1] : null,
        ];
    }
}
