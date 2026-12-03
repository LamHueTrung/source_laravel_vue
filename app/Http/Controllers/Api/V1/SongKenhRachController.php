<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\ErrorLogService;
use App\Services\SongKenhRachService;
use App\Services\SongKenhRachTileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class SongKenhRachController extends Controller
{
    public function __construct(
        private readonly SongKenhRachService $service,
        private readonly SongKenhRachTileService $tileService,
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
                'loai_thuy_he',
                'trang_thai',
                'geometry_type',
                'province_code',
                'has_polygon',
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
            $items = $this->service->getMapLayer($request->only([
                'loai_thuy_he',
                'geometry_type',
                'province_code',
                'bbox',
                'zoom',
                'tile_size',
                'limit',
            ]));

            $payload = [
                'success' => true,
                'data' => $items,
            ];

            $etag = '"'.md5(json_encode($payload)).'"';
            if ($request->header('If-None-Match') === $etag) {
                return response()->json(null, 304)
                    ->header('ETag', $etag)
                    ->header('Cache-Control', 'private, max-age=600');
            }

            return response()->json($payload)
                ->header('ETag', $etag)
                ->header('Cache-Control', 'private, max-age=600');
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function tile(Request $request, string $group, int $z, int $x, int $y): Response
    {
        if (! in_array($group, ['all', 'song', 'kenh-rach'], true) || $z < 0 || $z > 20 || $x < 0 || $y < 0) {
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

            $zoom = is_numeric($request->input('zoom')) ? (int) round((float) $request->input('zoom')) : null;
            $item = $this->service->identifyByPoint((float) $lat, (float) $lng, $zoom);

            return response()->json([
                'success' => true,
                'data' => $item,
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
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy dữ liệu sông, kênh rạch.',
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
                'ma_tuyen',
                'ten_tuyen',
                'loai_thuy_he',
                'cap_quan_ly',
                'province_code',
                'chieu_dai_m',
                'be_rong_m',
                'dien_tich_m2',
                'trang_thai',
                'polygon',
                'toado',
                'ghi_chu',
            ]);

            $result = $this->service->create($payload, $request->user()?->id);
            if ($result['success']) {
                $this->auditLog->record(
                    $request,
                    'create',
                    'song_kenh_rach',
                    'song_kenh_rachs',
                    $result['data']['id'] ?? null,
                    null,
                    $payload
                );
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
                'ma_tuyen',
                'ten_tuyen',
                'loai_thuy_he',
                'cap_quan_ly',
                'province_code',
                'chieu_dai_m',
                'be_rong_m',
                'dien_tich_m2',
                'trang_thai',
                'polygon',
                'toado',
                'ghi_chu',
            ]);

            $result = $this->service->update($id, $payload, $request->user()?->id);
            if ($result['success']) {
                $this->auditLog->record(
                    $request,
                    'update',
                    'song_kenh_rach',
                    'song_kenh_rachs',
                    $id,
                    null,
                    $payload
                );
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
                $this->auditLog->record($request, 'delete', 'song_kenh_rach', 'song_kenh_rachs', $id);
            }

            return response()->json($result, $result['success'] ? 200 : 404);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }
}
