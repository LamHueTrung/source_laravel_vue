<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeoWorkbenchProject extends Model
{
    protected $table = 'geo_workbench_projects';

    protected $fillable = [
        'name',
        'user_id',
        'input_type',
        'crs',
        'ward_code',
        'bbox_json',
        'source_image_path',
        'boundary_geojson_path',
        'input_vector_path',
        'osm_offline_path',
        'config_json',
        'status',
        'last_message',
    ];

    protected $casts = [
        'bbox_json' => 'array',
        'config_json' => 'array',
    ];

    public function layers(): HasMany
    {
        return $this->hasMany(GeoWorkbenchLayer::class, 'project_id');
    }
}
