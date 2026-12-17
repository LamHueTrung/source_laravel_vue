<?php

namespace App\Services;

use App\Models\GeoWorkbenchFeature;
use App\Models\GeoWorkbenchLayer;
use App\Models\GeoWorkbenchProject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GeoWorkbenchService
{
    public const OBIA_PRESETS = [
        'river' => [
            'key' => 'river',
            'label' => 'Sông ngòi / Mặt nước',
            'geometry_type' => 'Polygon',
            'color' => '#0EA5E9',
            'min_area_px' => 150,
            'max_area_px' => 5000000,
            'min_elongation' => 1.0,
            'simplify_tolerance' => 1.5,
        ],
        'road' => [
            'key' => 'road',
            'label' => 'Đường giao thông',
            'geometry_type' => 'LineString',
            'color' => '#F59E0B',
            'min_area_px' => 120,
            'max_area_px' => 2000000,
            'min_elongation' => 2.2,
            'simplify_tolerance' => 2.0,
        ],
        'canopy' => [
            'key' => 'canopy',
            'label' => 'Vườn cây / Vùng dừa',
            'geometry_type' => 'Polygon',
            'color' => '#10B981',
            'min_area_px' => 200,
            'max_area_px' => 10000000,
            'min_elongation' => 1.0,
            'simplify_tolerance' => 2.0,
        ],
        'building' => [
            'key' => 'building',
            'label' => 'Công trình / Mái nhà',
            'geometry_type' => 'Polygon',
            'color' => '#8B5CF6',
            'min_area_px' => 80,
            'max_area_px' => 500000,
            'min_elongation' => 1.0,
            'simplify_tolerance' => 1.0,
        ],
    ];

    public function listProjects(?int $userId = null): Collection
    {
        return GeoWorkbenchProject::query()
            ->select([
                'id', 'name', 'user_id', 'input_type', 'crs', 'ward_code',
                'bbox_json', 'status', 'last_message', 'updated_at',
            ])
            ->withCount('layers')
            ->when($userId !== null, fn ($q) => $q->where(fn ($sub) => $sub->where('user_id', $userId)->orWhereNull('user_id')))
            ->orderByDesc('updated_at')
            ->get();
    }

    public function getProjectDetail(int $projectId): GeoWorkbenchProject
    {
        return GeoWorkbenchProject::query()
            ->select([
                'id', 'name', 'user_id', 'input_type', 'crs', 'ward_code',
                'bbox_json', 'source_image_path', 'boundary_geojson_path',
                'input_vector_path', 'osm_offline_path', 'config_json',
                'status', 'last_message', 'created_at', 'updated_at',
            ])
            ->with([
                'layers' => fn ($q) => $q->select([
                    'id', 'project_id', 'name', 'layer_type', 'geometry_type',
                    'style_json', 'is_visible', 'feature_count', 'updated_at',
                ])->orderBy('id'),
                'layers.features' => fn ($q) => $q->select([
                    'id', 'layer_id', 'external_osm_id', 'name',
                    'geometry_json', 'properties_json', 'is_manual_edited', 'updated_at',
                ])->orderBy('id'),
            ])
            ->findOrFail($projectId);
    }

    public function createProject(array $data, ?int $userId = null): GeoWorkbenchProject
    {
        return GeoWorkbenchProject::create([
            'name' => $data['name'],
            'user_id' => $userId,
            'input_type' => $data['input_type'] ?? 'satellite_tile',
            'crs' => $data['crs'] ?? 'EPSG:4326',
            'ward_code' => $data['ward_code'] ?? null,
            'bbox_json' => $data['bbox_json'] ?? null,
            'config_json' => $data['config_json'] ?? self::OBIA_PRESETS['river'],
            'status' => 'draft',
        ]);
    }

    public function updateProject(GeoWorkbenchProject $project, array $data): GeoWorkbenchProject
    {
        $project->fill($data);
        $project->save();

        return $project;
    }

    public function storeProjectUpload(GeoWorkbenchProject $project, UploadedFile $file, string $kind): string
    {
        $dir = "geo_workbench/projects/{$project->id}";
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $filename = $kind.'_'.Str::random(8).'.'.$ext;
        $storedPath = $file->storeAs($dir, $filename, 'local');

        $columnMap = [
            'image' => 'source_image_path',
            'boundary' => 'boundary_geojson_path',
            'vector' => 'input_vector_path',
            'osm' => 'osm_offline_path',
        ];

        if (isset($columnMap[$kind])) {
            $project->{$columnMap[$kind]} = $storedPath;
            if ($kind === 'image') {
                $project->input_type = in_array($ext, ['tif', 'tiff'], true) ? 'geotiff' : 'image_geo';
            }
            $project->save();
        }

        return $storedPath;
    }

    public function triggerRunJob(GeoWorkbenchProject $project, array $config): array
    {
        $mergedConfig = array_merge($project->config_json ?? [], $config);
        $project->config_json = $mergedConfig;
        $project->status = 'running';
        $project->last_message = 'Đang khởi chạy FastSAM-OBIA Workbench...';
        $project->save();

        $workDir = storage_path("app/geo_workbench/projects/{$project->id}");
        if (! is_dir($workDir)) {
            @mkdir($workDir, 0775, true);
        }

        $configFile = $workDir.'/job_config.json';
        $outputGeojson = $workDir.'/output.geojson';
        $logFile = $workDir.'/job.log';

        $jobPayload = array_merge($mergedConfig, [
            'project_id' => $project->id,
            'crs' => $project->crs,
            'bbox' => $project->bbox_json,
            'source_image_path' => $project->source_image_path ? Storage::disk('local')->path($project->source_image_path) : null,
            'boundary_geojson_path' => $project->boundary_geojson_path ? Storage::disk('local')->path($project->boundary_geojson_path) : null,
            'input_vector_path' => $project->input_vector_path ? Storage::disk('local')->path($project->input_vector_path) : null,
            'osm_offline_path' => $project->osm_offline_path ? Storage::disk('local')->path($project->osm_offline_path) : null,
            'osm_cache_dir' => storage_path('app/geo_workbench/osm_cache'),
        ]);

        file_put_contents($configFile, json_encode($jobPayload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        @file_put_contents($logFile, '['.now()->format('H:i:s')."] Khởi chạy job GeoWorkbench #{$project->id}...\n");

        $script = base_path('scripts/satellite_ai/workbench/run_workbench.py');
        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = sprintf(
                'start /B "" py -u %s --config-file %s --output-geojson %s >> %s 2>&1',
                escapeshellarg($script),
                escapeshellarg($configFile),
                escapeshellarg($outputGeojson),
                escapeshellarg($logFile)
            );
            @pclose(@popen($cmd, 'r'));
        } else {
            $cmd = sprintf(
                'nohup python3 -u %s --config-file %s --output-geojson %s >> %s 2>&1 &',
                escapeshellarg($script),
                escapeshellarg($configFile),
                escapeshellarg($outputGeojson),
                escapeshellarg($logFile)
            );
            @exec($cmd);
        }

        return [
            'project_id' => $project->id,
            'status' => 'running',
            'log_file' => $logFile,
        ];
    }

    public function pollJobStatus(GeoWorkbenchProject $project): array
    {
        $workDir = storage_path("app/geo_workbench/projects/{$project->id}");
        $logFile = $workDir.'/job.log';
        $outputGeojson = $workDir.'/output.geojson';

        $rawLog = is_file($logFile) ? (string) @file_get_contents($logFile) : '';
        $lines = $rawLog !== '' ? array_slice(preg_split('/\r\n|\r|\n/', trim($rawLog)) ?: [], -80) : [];

        $progress = 0;
        if (preg_match_all('/\[PROGRESS\]\s*(\d+)%/i', $rawLog, $matches) && ! empty($matches[1])) {
            $progress = min(100, (int) end($matches[1]));
        }

        $state = $project->status;
        if ($rawLog !== '') {
            if (strpos($rawLog, '=== WORKBENCH_DONE ===') !== false) {
                $progress = 100;
                if ($state !== 'completed' && is_file($outputGeojson)) {
                    $this->importOutputGeojson($project, $outputGeojson);
                }
                $state = 'completed';
                $project->status = 'completed';
                $project->last_message = 'Hoàn tất phân tích FastSAM-OBIA.';
                $project->save();
            } elseif (preg_match('/Traceback|ModuleNotFoundError|FileNotFoundError|Error:/i', $rawLog)) {
                $state = 'failed';
                $project->status = 'failed';
                $project->last_message = 'Job gặp lỗi, vui lòng xem log.';
                $project->save();
            }
        }

        return [
            'status' => $state,
            'progress' => $progress,
            'log' => implode("\n", $lines),
            'updated_at' => is_file($logFile) ? date('Y-m-d H:i:s', (int) filemtime($logFile)) : null,
        ];
    }

    public function importOutputGeojson(GeoWorkbenchProject $project, string $outputPath): GeoWorkbenchLayer
    {
        $decoded = json_decode((string) file_get_contents($outputPath), true);
        $features = is_array($decoded['features'] ?? null) ? $decoded['features'] : [];
        $presetKey = (string) ($project->config_json['preset'] ?? 'river');
        $presetMeta = self::OBIA_PRESETS[$presetKey] ?? ['label' => 'AI Layer', 'color' => '#7C3AED', 'geometry_type' => 'Polygon'];

        return DB::transaction(function () use ($project, $features, $presetKey, $presetMeta) {
            $layer = GeoWorkbenchLayer::create([
                'project_id' => $project->id,
                'name' => $presetMeta['label'].' ('.now()->format('H:i').')',
                'layer_type' => $presetKey,
                'geometry_type' => (string) ($project->config_json['geometry_type'] ?? $presetMeta['geometry_type']),
                'style_json' => [
                    'stroke' => $presetMeta['color'],
                    'fill' => $presetMeta['color'].'33',
                    'width' => 2,
                ],
                'is_visible' => true,
                'feature_count' => count($features),
            ]);

            foreach ($features as $idx => $feat) {
                $props = is_array($feat['properties'] ?? null) ? $feat['properties'] : [];
                GeoWorkbenchFeature::create([
                    'layer_id' => $layer->id,
                    'external_osm_id' => isset($props['osm_id']) ? (string) $props['osm_id'] : null,
                    'name' => (string) ($props['name'] ?? ($presetMeta['label'].' #'.($idx + 1))),
                    'geometry_json' => json_encode($feat['geometry'] ?? [], JSON_UNESCAPED_UNICODE),
                    'properties_json' => $props,
                    'is_manual_edited' => false,
                ]);
            }

            return $layer;
        });
    }

    public function exportProject(GeoWorkbenchProject $project, string $format = 'geojson'): array
    {
        $detail = $this->getProjectDetail($project->id);
        $outFeatures = [];

        foreach ($detail->layers as $layer) {
            if (! $layer->is_visible) {
                continue;
            }
            foreach ($layer->features as $feature) {
                $geom = json_decode($feature->geometry_json, true);
                if (! is_array($geom)) {
                    continue;
                }
                $outFeatures[] = [
                    'type' => 'Feature',
                    'id' => $feature->id,
                    'geometry' => $geom,
                    'properties' => array_merge($feature->properties_json ?? [], [
                        'id' => $feature->id,
                        'layer_id' => $layer->id,
                        'layer_name' => $layer->name,
                        'layer_type' => $layer->layer_type,
                        'name' => $feature->name,
                        'osm_id' => $feature->external_osm_id,
                        'is_manual_edited' => $feature->is_manual_edited,
                    ]),
                ];
            }
        }

        if ($format === 'json') {
            return [
                'project' => [
                    'id' => $detail->id,
                    'name' => $detail->name,
                    'crs' => $detail->crs,
                    'bbox' => $detail->bbox_json,
                ],
                'count' => count($outFeatures),
                'items' => $outFeatures,
            ];
        }

        return [
            'type' => 'FeatureCollection',
            'crs' => $detail->crs,
            'features' => $outFeatures,
        ];
    }
}
