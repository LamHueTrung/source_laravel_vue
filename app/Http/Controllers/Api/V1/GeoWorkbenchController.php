<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GeoWorkbenchFeature;
use App\Models\GeoWorkbenchLayer;
use App\Models\GeoWorkbenchProject;
use App\Services\GeoWorkbenchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeoWorkbenchController extends Controller
{
    /** @var GeoWorkbenchService */
    private $service;

    public function __construct(GeoWorkbenchService $service)
    {
        $this->service = $service;
    }

    public function presets(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => array_values(GeoWorkbenchService::OBIA_PRESETS),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $userId = $request->user() ? $request->user()->id : null;
        $projects = $this->service->listProjects($userId);

        return response()->json([
            'success' => true,
            'data' => $projects,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'input_type' => ['nullable', 'in:satellite_tile,geotiff,image_geo,image_pixel'],
            'crs' => ['nullable', 'in:EPSG:4326,PIXEL'],
            'ward_code' => ['nullable', 'string', 'max:50'],
            'bbox_json' => ['nullable', 'array', 'size:4'],
            'config_json' => ['nullable', 'array'],
        ]);

        $userId = $request->user() ? $request->user()->id : null;
        $project = $this->service->createProject($validated, $userId);

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo project GeoWorkbench.',
            'data' => $project,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->service->getProjectDetail($id),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $project = GeoWorkbenchProject::findOrFail($id);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:200'],
            'crs' => ['sometimes', 'in:EPSG:4326,PIXEL'],
            'ward_code' => ['nullable', 'string', 'max:50'],
            'bbox_json' => ['nullable', 'array'],
            'config_json' => ['nullable', 'array'],
        ]);

        $updated = $this->service->updateProject($project, $validated);

        return response()->json([
            'success' => true,
            'data' => $updated,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $project = GeoWorkbenchProject::findOrFail($id);
        $project->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa project GeoWorkbench.',
        ]);
    }

    public function upload(Request $request, int $id): JsonResponse
    {
        $project = GeoWorkbenchProject::findOrFail($id);
        $validated = $request->validate([
            'kind' => ['required', 'in:image,boundary,vector,osm'],
            'file' => ['required', 'file', 'max:102400'], // max 100MB
        ]);

        $path = $this->service->storeProjectUpload($project, $request->file('file'), $validated['kind']);

        return response()->json([
            'success' => true,
            'message' => 'Tải file lên thành công.',
            'data' => [
                'kind' => $validated['kind'],
                'path' => $path,
                'project' => $project->fresh(),
            ],
        ]);
    }

    public function run(Request $request, int $id): JsonResponse
    {
        $project = GeoWorkbenchProject::findOrFail($id);
        $config = $request->input('config', []);
        if (! is_array($config)) {
            $config = [];
        }

        $result = $this->service->triggerRunJob($project, $config);

        return response()->json([
            'success' => true,
            'message' => 'Đã khởi chạy phân tích FastSAM-OBIA chạy nền.',
            'data' => $result,
        ]);
    }

    public function status(int $id): JsonResponse
    {
        $project = GeoWorkbenchProject::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->service->pollJobStatus($project),
        ]);
    }

    public function storeFeature(Request $request, int $layerId): JsonResponse
    {
        $layer = GeoWorkbenchLayer::findOrFail($layerId);
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'external_osm_id' => ['nullable', 'string', 'max:80'],
            'geometry_json' => ['required', 'string'],
            'properties_json' => ['nullable', 'array'],
        ]);

        $feature = GeoWorkbenchFeature::create([
            'layer_id' => $layer->id,
            'name' => $validated['name'] ?? 'Đối tượng mới',
            'external_osm_id' => $validated['external_osm_id'] ?? null,
            'geometry_json' => $validated['geometry_json'],
            'properties_json' => $validated['properties_json'] ?? [],
            'is_manual_edited' => true,
        ]);

        $layer->increment('feature_count');

        return response()->json([
            'success' => true,
            'data' => $feature,
        ], 201);
    }

    public function updateFeature(Request $request, int $featureId): JsonResponse
    {
        $feature = GeoWorkbenchFeature::findOrFail($featureId);
        $validated = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'external_osm_id' => ['sometimes', 'nullable', 'string', 'max:80'],
            'geometry_json' => ['sometimes', 'string'],
            'properties_json' => ['sometimes', 'nullable', 'array'],
        ]);

        $feature->fill($validated);
        $feature->is_manual_edited = true;
        $feature->save();

        return response()->json([
            'success' => true,
            'data' => $feature,
        ]);
    }

    public function destroyFeature(int $featureId): JsonResponse
    {
        $feature = GeoWorkbenchFeature::findOrFail($featureId);
        $layer = $feature->layer;
        $feature->delete();

        if ($layer && $layer->feature_count > 0) {
            $layer->decrement('feature_count');
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa đối tượng.',
        ]);
    }

    public function export(Request $request, int $id): JsonResponse
    {
        $project = GeoWorkbenchProject::findOrFail($id);
        $format = $request->query('format', 'geojson') === 'json' ? 'json' : 'geojson';
        $payload = $this->service->exportProject($project, $format);

        return response()->json($payload);
    }
}
