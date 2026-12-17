<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeoWorkbenchFeature extends Model
{
    protected $table = 'geo_workbench_features';

    protected $fillable = [
        'layer_id',
        'external_osm_id',
        'name',
        'geometry_json',
        'properties_json',
        'is_manual_edited',
    ];

    protected $casts = [
        'properties_json' => 'array',
        'is_manual_edited' => 'boolean',
    ];

    public function layer(): BelongsTo
    {
        return $this->belongsTo(GeoWorkbenchLayer::class, 'layer_id');
    }
}
