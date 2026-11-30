<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\DonViHanhChinhService;
use App\Services\ErrorLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class DonViHanhChinhController extends Controller
{
    public function __construct(
        private readonly DonViHanhChinhService $service,
        private readonly AuditLogService $auditLog,
        private readonly ErrorLogService $errorLog
    ) {}

    public function tree(Request $request): JsonResponse
    {
        try {
            $keyword = $request->input('keyword');
            $rootCode = (string) $request->input('root_code', 'all');
            $page = (int) $request->input('page', 1);
            $pageLimit = (int) $request->input('pagelimit', $request->input('limit', 50));
            $withPolygon = $request->boolean('with_polygon') || $request->boolean('include_polygon') || $request->input('polygon') === '1';

            $result = $this->service->getTree($keyword, $rootCode, $page, $pageLimit, $withPolygon);

            return response()->json([
                'success' => true,
                'data' => $result['items'],
                'pagination' => [
                    'total' => $result['total'],
                    'page' => $result['page'],
                    'pagelimit' => $result['pagelimit'],
                    'has_more' => $result['has_more'],
                    'total_pages' => $result['total_pages'],
                ],
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function parents(Request $request): JsonResponse
    {
        try {
            $rootCode = (string) $request->input('root_code', 'all');

            return response()->json([
                'success' => true,
                'data' => $this->service->getParentsList($rootCode),
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function boundaries(Request $request): JsonResponse
    {
        try {
            $province = $request->input('province', $request->input('province_code'));
            $includeChildren = $request->boolean('include_children', true);
            $withPolygon = $request->boolean('with_polygon', true);

            return response()->json([
                'success' => true,
                'data' => $this->service->getBoundaries($province, $includeChildren, $withPolygon),
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function provinces(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => $this->service->getProvinces(),
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function wards(Request $request): JsonResponse
    {
        try {
            $provinceCode = (string) $request->input('province_code', '');

            return response()->json([
                'success' => true,
                'data' => $this->service->getWardsByProvince($provinceCode),
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function detail(Request $request, string $id): JsonResponse
    {
        try {
            $item = $this->service->getDetail($id);
            if (! $item) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn vị hành chính.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $item,
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $payload = $request->only([
                'ProvinceCode',
                'ProvinceName',
                'ProvinceName_en',
                'ProvinceName_zh',
                'Description',
                'ProvinceParent',
                'polygon',
                'toado',
            ]);

            $result = $this->service->create($payload);
            if ($result['success']) {
                $this->auditLog->record(
                    'create',
                    'don_vi_hanh_chinh',
                    'province',
                    $result['data']['id'] ?? null,
                    null,
                    $payload
                );
            }

            return response()->json($result, $result['success'] ? 200 : 422);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $payload = $request->only([
                'ProvinceCode',
                'ProvinceName',
                'ProvinceName_en',
                'ProvinceName_zh',
                'Description',
                'ProvinceParent',
                'polygon',
                'toado',
            ]);

            $result = $this->service->update($id, $payload);
            if ($result['success']) {
                $this->auditLog->record(
                    'update',
                    'don_vi_hanh_chinh',
                    'province',
                    $result['data']['id'] ?? null,
                    null,
                    $payload
                );
            }

            return response()->json($result, $result['success'] ? 200 : 422);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        try {
            $result = $this->service->delete($id);
            if ($result['success']) {
                $this->auditLog->record('delete', 'don_vi_hanh_chinh', 'province', is_numeric($id) ? (int) $id : null);
            }

            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }
}
