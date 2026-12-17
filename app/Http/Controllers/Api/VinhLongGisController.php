<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VinhLongGisQueryService;
use App\Services\VinhLongGisTileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

class VinhLongGisController extends Controller
{
    public function __construct(
        private readonly VinhLongGisTileService $tileService,
        private readonly VinhLongGisQueryService $queryService,
    ) {}

    public function quyHoachVnTile(int $z, int $x, int $y): Response
    {
        if ($z < 0 || $z > 20 || $x < 0 || $y < 0) {
            abort(422, 'Tọa độ tile không hợp lệ.');
        }

        $png = $this->tileService->getOrFetchQuyHoachVnTile($z, $x, $y);
        if ($png === null) {
            return response('', 204);
        }

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function himawariTile(int $z, int $x, int $y): Response
    {
        if ($z < 0 || $z > 10 || $x < 0 || $y < 0) {
            abort(422, 'Tọa độ tile không hợp lệ.');
        }

        $jpg = $this->tileService->getOrFetchHimawariTile($z, $x, $y);
        if ($jpg === null) {
            return response('', 204);
        }

        return response($jpg, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }

    public function tilePng(string $layer, int $z, int $x, int $y): Response
    {
        if (! $this->tileService->supportsLayer($layer)) {
            abort(404, 'Layer tile không tồn tại.');
        }

        if ($z < 0 || $z > 22 || $x < 0 || $y < 0) {
            abort(422, 'Tọa độ tile không hợp lệ.');
        }

        $png = $this->tileService->getOrRenderPngTile($layer, $z, $x, $y);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }

    public function identify(Request $request): JsonResponse
    {
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return response()->json(['data' => null, 'message' => 'Tọa độ lat/lng không hợp lệ.'], 422);
        }

        $zoom = (int) $request->query('zoom', 14);
        $rawLayers = trim((string) $request->query('layers', ''));
        $layers = $rawLayers !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $rawLayers))))
            : [];

        $item = $this->queryService->identifyFeature((float) $lat, (float) $lng, $zoom, $layers);

        return response()->json(['data' => $item]);
    }

    public function clearTileCache(Request $request): JsonResponse
    {
        $layer = $request->input('layer');
        $this->tileService->clearCache(is_string($layer) && $layer !== '' ? $layer : null);

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa cache tile GIS Vĩnh Long.',
        ]);
    }

    public function tile(string $layer, int $z, int $x, int $y): Response
    {
        if (! $this->tileService->supportsLayer($layer)) {
            abort(404, 'Layer vector tile không tồn tại.');
        }

        if ($z < 0 || $z > 22 || $x < 0 || $y < 0) {
            abort(422, 'Tọa độ tile không hợp lệ.');
        }

        $mvt = $this->tileService->getVectorTile($layer, $z, $x, $y);

        if ($mvt === '') {
            return response('', 204, [
                'Content-Type' => 'application/vnd.mapbox-vector-tile',
                'Cache-Control' => 'public, max-age=300',
            ]);
        }

        return response($mvt, 200, [
            'Content-Type' => 'application/vnd.mapbox-vector-tile',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }

    public function bridgeLoads(Request $request): JsonResponse
    {
        $bbox = $this->parseBbox($request->query('bbox'));
        if ($request->has('bbox') && $bbox === null) {
            return response()->json(['message' => 'Tham số bbox không hợp lệ (minLng,minLat,maxLng,maxLat).'], 422);
        }

        $data = $this->queryService->getBridgeLoadsGeoJson([
            'bbox' => $bbox,
            'max_load_ton' => $request->query('max_load_ton'),
            'q' => $request->query('q'),
            'limit' => $request->query('limit', 500),
        ]);

        return response()->json($data);
    }

    public function retailPois(Request $request): JsonResponse
    {
        $bbox = $this->parseBbox($request->query('bbox'));
        if ($request->has('bbox') && $bbox === null) {
            return response()->json(['message' => 'Tham số bbox không hợp lệ (minLng,minLat,maxLng,maxLat).'], 422);
        }

        $data = $this->queryService->getRetailPoisGeoJson([
            'bbox' => $bbox,
            'loai_hinh' => $request->query('loai_hinh'),
            'huyen_thi' => $request->query('huyen_thi'),
            'q' => $request->query('q'),
            'limit' => $request->query('limit', 500),
        ]);

        return response()->json($data);
    }

    public function detail(string $layer, int $id): JsonResponse
    {
        try {
            $detail = $this->queryService->getFeatureDetail($layer, $id);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        if ($detail === null) {
            return response()->json(['message' => 'Không tìm thấy đối tượng GIS.'], 404);
        }

        return response()->json($detail);
    }

    public function syncLogs(Request $request): JsonResponse
    {
        $limit = (int) $request->query('limit', 20);

        return response()->json([
            'data' => $this->queryService->getSyncLogs($limit),
        ]);
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    private function parseBbox(mixed $raw): ?array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $parts = array_map('trim', explode(',', $raw));
        if (count($parts) !== 4) {
            return null;
        }

        foreach ($parts as $p) {
            if (! is_numeric($p)) {
                return null;
            }
        }

        $minLng = (float) $parts[0];
        $minLat = (float) $parts[1];
        $maxLng = (float) $parts[2];
        $maxLat = (float) $parts[3];

        if ($minLng >= $maxLng || $minLat >= $maxLat) {
            return null;
        }

        return [$minLng, $minLat, $maxLng, $maxLat];
    }
}
