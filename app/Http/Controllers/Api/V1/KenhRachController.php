<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\KenhRach;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KenhRachController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $cap = trim((string) $request->query('cap_kenh', ''));
        $perPage = min(max((int) $request->query('per_page', 15), 5), 100);

        $items = KenhRach::query()
            ->select([
                'id', 'ma_kenh', 'ten_kenh', 'cap_kenh', 'co_so_xi_nghiep_id',
                'chieu_dai_m', 'be_rong_m', 'trang_thai', 'geojson', 'ghi_chu', 'created_at',
            ])
            ->with('coSoXiNghiep:id,ten_co_so')
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('ma_kenh', 'like', "%{$search}%")
                ->orWhere('ten_kenh', 'like', "%{$search}%")))
            ->when($cap !== '', fn ($q) => $q->where('cap_kenh', $cap))
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ma_kenh' => ['required', 'string', 'max:50', 'unique:kenh_rachs,ma_kenh'],
            'ten_kenh' => ['required', 'string', 'max:220'],
            'cap_kenh' => ['required', 'in:cap_1,cap_2,cap_3,noi_dong'],
            'co_so_xi_nghiep_id' => ['nullable', 'integer', 'exists:co_so_xi_nghieps,id'],
            'chieu_dai_m' => ['required', 'numeric', 'min:0'],
            'be_rong_m' => ['required', 'numeric', 'min:0'],
            'trang_thai' => ['required', 'in:binh_thuong,boi_lang,o_nhiem,dang_nao_vet'],
            'geojson' => ['nullable', 'array'],
            'ghi_chu' => ['nullable', 'string', 'max:1000'],
        ]);

        $item = KenhRach::query()->create([...$validated, 'created_by' => $request->user()?->id]);
        $this->auditLogService->record($request, 'create', 'kenh_rach', KenhRach::class, $item->id, null, $validated);

        return response()->json(['data' => $item->load('coSoXiNghiep:id,ten_co_so'), 'message' => 'Thêm kênh rạch thành công.'], 201);
    }

    public function update(Request $request, KenhRach $kenhRach): JsonResponse
    {
        $validated = $request->validate([
            'ma_kenh' => ['required', 'string', 'max:50', Rule::unique('kenh_rachs', 'ma_kenh')->ignore($kenhRach->id)],
            'ten_kenh' => ['required', 'string', 'max:220'],
            'cap_kenh' => ['required', 'in:cap_1,cap_2,cap_3,noi_dong'],
            'co_so_xi_nghiep_id' => ['nullable', 'integer', 'exists:co_so_xi_nghieps,id'],
            'chieu_dai_m' => ['required', 'numeric', 'min:0'],
            'be_rong_m' => ['required', 'numeric', 'min:0'],
            'trang_thai' => ['required', 'in:binh_thuong,boi_lang,o_nhiem,dang_nao_vet'],
            'geojson' => ['nullable', 'array'],
            'ghi_chu' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $kenhRach->only(['ma_kenh', 'ten_kenh', 'trang_thai']);
        $kenhRach->update([...$validated, 'updated_by' => $request->user()?->id]);
        $this->auditLogService->record($request, 'update', 'kenh_rach', KenhRach::class, $kenhRach->id, $old, $validated);

        return response()->json(['data' => $kenhRach->fresh()->load('coSoXiNghiep:id,ten_co_so'), 'message' => 'Cập nhật kênh rạch thành công.']);
    }

    public function destroy(Request $request, KenhRach $kenhRach): JsonResponse
    {
        $old = $kenhRach->only(['id', 'ma_kenh', 'ten_kenh']);
        $kenhRach->delete();
        $this->auditLogService->record($request, 'delete', 'kenh_rach', KenhRach::class, $old['id'], $old, null);

        return response()->json(['message' => 'Xóa kênh rạch thành công.']);
    }
}
