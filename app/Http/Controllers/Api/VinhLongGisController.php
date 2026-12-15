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
