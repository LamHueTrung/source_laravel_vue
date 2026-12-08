<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\DiaDiemGisService;
use App\Services\ErrorLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class DiaDiemGisController extends Controller
{
    public function __construct(
        private readonly DiaDiemGisService $service,
        private readonly AuditLogService $auditLog,
        private readonly ErrorLogService $errorLog
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = (int) $request->input('per_page', $request->input('pagelimit', 15));
            $items = $this->service->paginate($request->only([
                'keyword',
                'search',
                'loai_dia_diem',
                'trang_thai',
                'hien_thi_ban_do',
            ]), $perPage);

            return response()->json([
                'success' => true,
                'data' => $items->items(),
                'pagination' => [
                    'total' => $items->total(),
                    'page' => $items->currentPage(),
                    'per_page' => $items->perPage(),
                    'total_pages' => $items->lastPage(),
                ],
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function mapLayer(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => $this->service->getMapLayer($request->only(['loai_dia_diem'])),
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $item = $this->service->getDetail($id);
            if (! $item) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy địa điểm.'], 404);
            }

            return response()->json(['success' => true, 'data' => $item]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $payload = $request->only([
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
                'polygon',
                'toado',
                'ghi_chu',
                'hinh_anh',
            ]);

            $result = $this->service->create($payload, $request->user()?->id);
            if ($result['success']) {
                $this->auditLog->record($request, 'create', 'dia_diem_gis', 'dia_diem_gis', $result['data']['id'] ?? null, null, $payload);
            }

            return response()->json($result, $result['success'] ? 201 : 422);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $payload = $request->only([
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
                'polygon',
                'toado',
                'ghi_chu',
                'hinh_anh',
            ]);

            $result = $this->service->update($id, $payload, $request->user()?->id);
            if ($result['success']) {
                $this->auditLog->record($request, 'update', 'dia_diem_gis', 'dia_diem_gis', $id, null, $payload);
            }

            return response()->json($result, $result['success'] ? 200 : 422);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $result = $this->service->delete($id);
            if ($result['success']) {
                $this->auditLog->record($request, 'delete', 'dia_diem_gis', 'dia_diem_gis', $id);
            }

            return response()->json($result, $result['success'] ? 200 : 404);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }
}
