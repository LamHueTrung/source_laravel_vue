<?php

namespace App\Services;

use App\Models\VungDua;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class VungDuaService
{
    public const CLASSIFICATIONS = [
        'unclassified',
        'conventional',
        'organic_planned',
        'organic_converting',
        'organic_certified',
    ];

    public const TRANG_THAI = ['active', 'inactive'];

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $safePerPage = max(1, min($perPage, 100));
        $keyword = trim((string) ($filters['keyword'] ?? $filters['search'] ?? ''));
        $classification = trim((string) ($filters['classification'] ?? ''));
        $trangThai = trim((string) ($filters['trang_thai'] ?? ''));
        $provinceCode = trim((string) ($filters['province_code'] ?? ''));

        return VungDua::query()
            ->select([
                'id',
                'source_fid',
                'ma_vung',
                'ten_vung',
                'classification',
                'province_code',
                'dien_tich_ha',
                'trang_thai',
                'geometry_type',
                'toado',
                'ghi_chu',
                'hinh_anh',
                'created_at',
                'updated_at',
                DB::raw("CASE WHEN polygon IS NOT NULL AND polygon <> '' THEN 1 ELSE 0 END AS has_polygon"),
            ])
            ->when($keyword !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('ma_vung', 'like', "%{$keyword}%")
                ->orWhere('ten_vung', 'like', "%{$keyword}%")
                ->orWhere('source_fid', 'like', "%{$keyword}%")))
            ->when($classification !== '', fn ($q) => $q->where('classification', $classification))
            ->when($trangThai !== '', fn ($q) => $q->where('trang_thai', $trangThai))
            ->when($provinceCode !== '', fn ($q) => $q->where('province_code', $provinceCode))
            ->orderByDesc('id')
            ->paginate($safePerPage);
    }

    public function getDetail(int $id): ?array
    {
        $item = VungDua::query()
            ->select([
                'id',
                'source_fid',
                'ma_vung',
                'ten_vung',
                'classification',
                'province_code',
                'dien_tich_ha',
                'trang_thai',
                'geometry_type',
                'polygon',
                'toado',
                'source_properties',
                'ghi_chu',
                'hinh_anh',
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
        $model = VungDua::query()->create($data);

        return [
            'success' => true,
            'message' => 'Thêm mới vùng dừa thành công.',
            'data' => $this->getDetail($model->id),
        ];
    }

    public function update(int $id, array $payload, ?int $actorId = null): array
    {
        $model = VungDua::query()->select(['id'])->find($id);
        if (! $model) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy dữ liệu vùng dừa.',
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
            'message' => 'Cập nhật vùng dừa thành công.',
            'data' => $this->getDetail($model->id),
        ];
    }

    public function delete(int $id): array
    {
        $model = VungDua::query()->select(['id'])->find($id);
        if (! $model) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy dữ liệu vùng dừa.',
            ];
        }

        $model->delete();

        return [
            'success' => true,
            'message' => 'Xóa vùng dừa thành công.',
        ];
    }

    public function identifyByPoint(float $lat, float $lng): ?array
    {
        $pad = 0.03;
        $rows = VungDua::query()
            ->select([
                'id',
                'ma_vung',
                'ten_vung',
                'classification',
                'dien_tich_ha',
                'trang_thai',
                'toado',
                'source_properties',
                'ghi_chu',
                'hinh_anh',
                'polygon',
            ])
            ->whereNotNull('polygon')
            ->where('polygon', '<>', '')
            ->get()
            ->filter(function (VungDua $row) use ($lat, $lng, $pad): bool {
                [$rLat, $rLng] = $this->splitToado($row->toado);
                if ($rLat === null || $rLng === null) {
                    return true;
                }

                return abs($rLat - $lat) <= $pad && abs($rLng - $lng) <= $pad;
            });

        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->polygon, true);
            if (! is_array($decoded)) {
                continue;
            }
            if ($this->geoJsonContainsPoint($decoded, $lng, $lat)) {
                $data = $row->toArray();
                unset($data['polygon']);

                return $data;
            }
        }

        return null;
    }

    /**
     * Tính bounding box [minLng, minLat, maxLng, maxLat] của toàn bộ dữ liệu vùng dừa.
     *
     * @return array<int, float>|null
     */
    public function getDataExtent(): ?array
    {
        $rows = VungDua::query()
            ->select(['toado'])
            ->where('trang_thai', 'active')
            ->whereNotNull('toado')
            ->where('toado', '<>', '')
            ->get();

        $minLat = null;
        $maxLat = null;
        $minLng = null;
        $maxLng = null;

        foreach ($rows as $row) {
            [$lat, $lng] = $this->splitToado($row->toado);
            if ($lat === null || $lng === null) {
                continue;
            }
            $minLat = $minLat === null ? $lat : min($minLat, $lat);
            $maxLat = $maxLat === null ? $lat : max($maxLat, $lat);
            $minLng = $minLng === null ? $lng : min($minLng, $lng);
            $maxLng = $maxLng === null ? $lng : max($maxLng, $lng);
        }

        if ($minLat === null || $minLng === null || $maxLat === null || $maxLng === null) {
            return null;
        }

        // Thêm padding nhỏ ~0.015 độ để bao trọn polygon ngoài cùng
        $pad = 0.015;

        return [$minLng - $pad, $minLat - $pad, $maxLng + $pad, $maxLat + $pad];
    }

    private function makeValidator(array $payload, ?int $ignoreId = null)
    {
        $unique = Rule::unique('vung_duas', 'ma_vung');
        if ($ignoreId !== null) {
            $unique = $unique->ignore($ignoreId);
        }

        return Validator::make($payload, [
            'ma_vung' => ['required', 'string', 'max:80', $unique],
            'ten_vung' => ['required', 'string', 'max:255'],
            'classification' => ['required', Rule::in(self::CLASSIFICATIONS)],
            'province_code' => ['nullable', 'string', 'max:50'],
            'dien_tich_ha' => ['nullable', 'numeric', 'min:0'],
            'trang_thai' => ['required', Rule::in(self::TRANG_THAI)],
            'polygon' => ['nullable'],
            'toado' => ['nullable', 'string', 'max:255'],
            'ghi_chu' => ['nullable', 'string', 'max:2000'],
            'hinh_anh' => ['nullable', 'array', 'max:5'],
            'hinh_anh.*.uuid' => ['required', 'string', 'max:100'],
            'hinh_anh.*.url' => ['required', 'string', 'max:1000'],
            'hinh_anh.*.thumb' => ['nullable', 'string', 'max:5000'],
            'hinh_anh.*.name' => ['nullable', 'string', 'max:255'],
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

    private function geoJsonContainsPoint(array $geojson, float $lng, float $lat): bool
    {
        $type = $geojson['type'] ?? '';
        if ($type === 'FeatureCollection') {
            foreach ($geojson['features'] ?? [] as $feature) {
                if (is_array($feature) && $this->geoJsonContainsPoint($feature, $lng, $lat)) {
                    return true;
                }
            }

            return false;
        }
        if ($type === 'Feature') {
            return is_array($geojson['geometry'] ?? null)
                && $this->geoJsonContainsPoint($geojson['geometry'], $lng, $lat);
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
        $count = count($rings);
        for ($i = 1; $i < $count; $i++) {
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
}
