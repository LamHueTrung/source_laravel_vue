<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\ErrorLogService;
use App\Services\VungDuaService;
use App\Services\VungDuaTileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class VungDuaController extends Controller
{
    public function __construct(
        private readonly VungDuaService $service,
        private readonly VungDuaTileService $tileService,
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
                'classification',
                'trang_thai',
                'province_code',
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

    public function tile(Request $request, string $group, int $z, int $x, int $y): Response
    {
        if ($group !== 'all' || $z < 0 || $z > 20 || $x < 0 || $y < 0) {
            return response('', 404);
        }

        $png = $this->tileService->getOrRenderTile($group, $z, $x, $y);
        $etag = '"'.md5($png).'"';

        if ($request->header('If-None-Match') === $etag) {
            return response('', 304)
                ->header('ETag', $etag)
                ->header('Cache-Control', 'public, max-age=86400');
        }

        return response($png, 200)
            ->header('Content-Type', 'image/png')
            ->header('ETag', $etag)
            ->header('Cache-Control', 'public, max-age=86400');
    }

    public function identify(Request $request): JsonResponse
    {
        try {
            $lat = $request->input('lat');
            $lng = $request->input('lng');
            if (! is_numeric($lat) || ! is_numeric($lng)) {
                return response()->json(['success' => true, 'data' => null]);
            }

            return response()->json([
                'success' => true,
                'data' => $this->service->identifyByPoint((float) $lat, (float) $lng),
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function extent(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => $this->service->getDataExtent(),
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
                return response()->json(['success' => false, 'message' => 'Không tìm thấy vùng dừa.'], 404);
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
                'ma_vung',
                'ten_vung',
                'classification',
                'province_code',
                'dien_tich_ha',
                'trang_thai',
                'polygon',
                'toado',
                'ghi_chu',
                'hinh_anh',
            ]);

            $result = $this->service->create($payload, $request->user()?->id);
            if ($result['success']) {
                $this->tileService->clearCache();
                $this->auditLog->record($request, 'create', 'vung_dua', 'vung_duas', $result['data']['id'] ?? null, null, $payload);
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
                'ma_vung',
                'ten_vung',
                'classification',
                'province_code',
                'dien_tich_ha',
                'trang_thai',
                'polygon',
                'toado',
                'ghi_chu',
                'hinh_anh',
            ]);

            $result = $this->service->update($id, $payload, $request->user()?->id);
            if ($result['success']) {
                $this->tileService->clearCache();
                $this->auditLog->record($request, 'update', 'vung_dua', 'vung_duas', $id, null, $payload);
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
                $this->tileService->clearCache();
                $this->auditLog->record($request, 'delete', 'vung_dua', 'vung_duas', $id);
            }

            return response()->json($result, $result['success'] ? 200 : 404);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }
}
