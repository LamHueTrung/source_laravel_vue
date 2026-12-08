<?php

namespace App\Services;

use App\Models\DiaDiemGis;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DiaDiemGisService
{
    public const LOAI_DIA_DIEM = ['nha', 'vuon', 'khu_vuc', 'su_kien', 'dia_diem', 'khac'];

    public const TRANG_THAI = ['active', 'inactive'];

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $safePerPage = max(1, min($perPage, 100));
        $keyword = trim((string) ($filters['keyword'] ?? $filters['search'] ?? ''));
        $loai = trim((string) ($filters['loai_dia_diem'] ?? ''));
        $trangThai = trim((string) ($filters['trang_thai'] ?? ''));
        $hienThi = $filters['hien_thi_ban_do'] ?? null;

        return DiaDiemGis::query()
            ->select([
                'id',
                'ma_dia_diem',
                'ten_dia_diem',
                'loai_dia_diem',
                'mau_sac',
                'dia_chi',
                'province_code',
                'dien_tich_m2',
                'chu_vi_m',
                'hien_thi_ban_do',
                'trang_thai',
                'geometry_type',
                'toado',
                'hinh_anh',
                'created_at',
                'updated_at',
                DB::raw("CASE WHEN polygon IS NOT NULL AND polygon <> '' THEN 1 ELSE 0 END AS has_polygon"),
            ])
            ->when($keyword !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('ma_dia_diem', 'like', "%{$keyword}%")
                ->orWhere('ten_dia_diem', 'like', "%{$keyword}%")
                ->orWhere('dia_chi', 'like', "%{$keyword}%")))
            ->when($loai !== '', fn ($q) => $q->where('loai_dia_diem', $loai))
            ->when($trangThai !== '', fn ($q) => $q->where('trang_thai', $trangThai))
            ->when($hienThi === '1' || $hienThi === true, fn ($q) => $q->where('hien_thi_ban_do', true))
            ->when($hienThi === '0' || $hienThi === false, fn ($q) => $q->where('hien_thi_ban_do', false))
            ->orderByDesc('id')
            ->paginate($safePerPage);
    }

    public function getMapLayer(array $filters = []): Collection
    {
        $loai = trim((string) ($filters['loai_dia_diem'] ?? ''));

        return DiaDiemGis::query()
            ->select([
                'id',
                'ma_dia_diem',
                'ten_dia_diem',
                'loai_dia_diem',
                'mau_sac',
                'dia_chi',
                'dien_tich_m2',
                'chu_vi_m',
                'geometry_type',
                'polygon',
                'toado',
                'ghi_chu',
                'hinh_anh',
            ])
            ->where('hien_thi_ban_do', true)
            ->where('trang_thai', 'active')
            ->when($loai !== '', fn ($q) => $q->where('loai_dia_diem', $loai))
            ->orderByDesc('id')
            ->limit(1000)
            ->get();
    }

    public function getDetail(int $id): ?array
    {
        $item = DiaDiemGis::query()
            ->select([
                'id',
                'ma_dia_diem',
                'ten_dia_diem',
                'loai_dia_diem',
                'mau_sac',
                'dia_chi',
                'province_code',
                'dien_tich_m2',
                'chu_vi_m',
                'hien_thi_ban_do',
                'trang_thai',
                'geometry_type',
                'polygon',
                'toado',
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
        $model = DiaDiemGis::query()->create($data);

        return [
            'success' => true,
            'message' => 'Thêm mới địa điểm thành công.',
            'data' => $this->getDetail($model->id),
        ];
    }

    public function update(int $id, array $payload, ?int $actorId = null): array
    {
        $model = DiaDiemGis::query()->select(['id'])->find($id);
        if (! $model) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy địa điểm.',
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
            'message' => 'Cập nhật địa điểm thành công.',
            'data' => $this->getDetail($model->id),
        ];
    }

    public function delete(int $id): array
    {
        $model = DiaDiemGis::query()->select(['id'])->find($id);
        if (! $model) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy địa điểm.',
            ];
        }

        $model->delete();

        return [
            'success' => true,
            'message' => 'Xóa địa điểm thành công.',
        ];
    }

    private function makeValidator(array $payload, ?int $ignoreId = null)
    {
        $unique = Rule::unique('dia_diem_gis', 'ma_dia_diem');
        if ($ignoreId !== null) {
            $unique = $unique->ignore($ignoreId);
        }

        return Validator::make($payload, [
            'ma_dia_diem' => ['required', 'string', 'max:60', $unique],
            'ten_dia_diem' => ['required', 'string', 'max:255'],
            'loai_dia_diem' => ['required', Rule::in(self::LOAI_DIA_DIEM)],
            'mau_sac' => ['nullable', 'string', 'max:20'],
            'dia_chi' => ['nullable', 'string', 'max:500'],
            'province_code' => ['nullable', 'string', 'max:50'],
            'dien_tich_m2' => ['nullable', 'numeric', 'min:0'],
            'chu_vi_m' => ['nullable', 'numeric', 'min:0'],
            'hien_thi_ban_do' => ['nullable', 'boolean'],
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

        if (! $geometryType && ! empty($validated['toado'])) {
            $geometryType = 'Point';
        }

        $validated['polygon'] = $polygonStr;
        $validated['geometry_type'] = $geometryType;
        $validated['mau_sac'] = $validated['mau_sac'] ?: '#2563EB';
        $validated['hien_thi_ban_do'] = (bool) ($validated['hien_thi_ban_do'] ?? true);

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
