<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CongTrinhThuyLoi;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CongTrinhThuyLoiController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $loai = trim((string) $request->query('loai_cong_trinh', ''));
        $perPage = min(max((int) $request->query('per_page', 15), 5), 100);

        $items = CongTrinhThuyLoi::query()
            ->select([
                'id', 'ma_cong_trinh', 'ten_cong_trinh', 'loai_cong_trinh', 'co_so_xi_nghiep_id',
                'dia_diem', 'cong_suat', 'trang_thai', 'kinh_do', 'vi_do', 'ghi_chu', 'created_at',
            ])
            ->with('coSoXiNghiep:id,ten_co_so')
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('ma_cong_trinh', 'like', "%{$search}%")
                ->orWhere('ten_cong_trinh', 'like', "%{$search}%")))
            ->when($loai !== '', fn ($q) => $q->where('loai_cong_trinh', $loai))
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ma_cong_trinh' => ['required', 'string', 'max:50', 'unique:cong_trinh_thuy_lois,ma_cong_trinh'],
            'ten_cong_trinh' => ['required', 'string', 'max:220'],
            'loai_cong_trinh' => ['required', 'in:cong_ngan_trieu,tram_bom,ho_chua,de_bao,khac'],
            'co_so_xi_nghiep_id' => ['nullable', 'integer', 'exists:co_so_xi_nghieps,id'],
            'dia_diem' => ['nullable', 'string', 'max:300'],
            'cong_suat' => ['nullable', 'string', 'max:100'],
            'trang_thai' => ['required', 'in:hoat_dong,bao_tri,ngung_hoat_dong'],
            'kinh_do' => ['nullable', 'numeric', 'between:-180,180'],
            'vi_do' => ['nullable', 'numeric', 'between:-90,90'],
            'ghi_chu' => ['nullable', 'string', 'max:1000'],
        ]);

        $item = CongTrinhThuyLoi::query()->create([...$validated, 'created_by' => $request->user()?->id]);
        $this->auditLogService->record($request, 'create', 'cong_trinh_thuy_loi', CongTrinhThuyLoi::class, $item->id, null, $validated);

        return response()->json(['data' => $item->load('coSoXiNghiep:id,ten_co_so'), 'message' => 'Thêm công trình thủy lợi thành công.'], 201);
    }

    public function update(Request $request, CongTrinhThuyLoi $congTrinhThuyLoi): JsonResponse
    {
        $validated = $request->validate([
            'ma_cong_trinh' => ['required', 'string', 'max:50', Rule::unique('cong_trinh_thuy_lois', 'ma_cong_trinh')->ignore($congTrinhThuyLoi->id)],
            'ten_cong_trinh' => ['required', 'string', 'max:220'],
            'loai_cong_trinh' => ['required', 'in:cong_ngan_trieu,tram_bom,ho_chua,de_bao,khac'],
            'co_so_xi_nghiep_id' => ['nullable', 'integer', 'exists:co_so_xi_nghieps,id'],
            'dia_diem' => ['nullable', 'string', 'max:300'],
            'cong_suat' => ['nullable', 'string', 'max:100'],
            'trang_thai' => ['required', 'in:hoat_dong,bao_tri,ngung_hoat_dong'],
            'kinh_do' => ['nullable', 'numeric', 'between:-180,180'],
            'vi_do' => ['nullable', 'numeric', 'between:-90,90'],
            'ghi_chu' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $congTrinhThuyLoi->only(['ma_cong_trinh', 'ten_cong_trinh', 'trang_thai']);
        $congTrinhThuyLoi->update([...$validated, 'updated_by' => $request->user()?->id]);
        $this->auditLogService->record($request, 'update', 'cong_trinh_thuy_loi', CongTrinhThuyLoi::class, $congTrinhThuyLoi->id, $old, $validated);

        return response()->json(['data' => $congTrinhThuyLoi->fresh()->load('coSoXiNghiep:id,ten_co_so'), 'message' => 'Cập nhật công trình thủy lợi thành công.']);
    }

    public function destroy(Request $request, CongTrinhThuyLoi $congTrinhThuyLoi): JsonResponse
    {
        $old = $congTrinhThuyLoi->only(['id', 'ma_cong_trinh', 'ten_cong_trinh']);
        $congTrinhThuyLoi->delete();
        $this->auditLogService->record($request, 'delete', 'cong_trinh_thuy_loi', CongTrinhThuyLoi::class, $old['id'], $old, null);

        return response()->json(['message' => 'Xóa công trình thủy lợi thành công.']);
    }
}
