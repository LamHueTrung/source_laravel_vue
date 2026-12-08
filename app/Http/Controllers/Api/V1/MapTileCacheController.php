<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\ErrorLogService;
use App\Services\MapTiles\MapTileCacheManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class MapTileCacheController extends Controller
{
    public function __construct(
        private readonly MapTileCacheManagerService $service,
        private readonly AuditLogService $auditLog,
        private readonly ErrorLogService $errorLog
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => $this->service->listLayers(),
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function precache(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'layer' => ['required', 'string', 'max:100'],
                'province_code' => ['nullable', 'string', 'max:50'],
                'min_zoom' => ['nullable', 'integer', 'min:0', 'max:16'],
                'max_zoom' => ['nullable', 'integer', 'min:0', 'max:16'],
                'clear' => ['nullable', 'boolean'],
            ]);

            $result = $this->service->dispatchBackgroundPrecache($validated['layer'], $validated);
            if ($result['success']) {
                $this->auditLog->record($request, 'update', 'map_tile_cache', 'tile_cache', null, null, $validated);
            }

            $statusCode = $result['success'] ? 202 : (($result['already_running'] ?? false) ? 409 : 422);

            return response()->json($result, $statusCode);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function status(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => $this->service->getAllPrecacheStatuses(),
            ]);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function cancel(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'layer' => ['required', 'string', 'max:100'],
            ]);

            $result = $this->service->cancelPrecache($validated['layer']);

            return response()->json($result, $result['success'] ? 200 : 422);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }

    public function destroy(Request $request, string $layerKey): JsonResponse
    {
        try {
            $result = $this->service->clearLayerCache($layerKey);
            if ($result['success']) {
                $this->auditLog->record($request, 'delete', 'map_tile_cache', 'tile_cache', null, ['layer' => $layerKey], null);
            }

            return response()->json($result, $result['success'] ? 200 : 404);
        } catch (Throwable $e) {
            return $this->errorLog->handleApiException($e, $request);
        }
    }
}
