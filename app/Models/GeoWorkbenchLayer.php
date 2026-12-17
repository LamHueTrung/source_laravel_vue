<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeoWorkbenchLayer extends Model
{
    protected $table = 'geo_workbench_layers';

    protected $fillable = [
        'project_id',
        'name',
        'layer_type',
        'geometry_type',
        'style_json',
        'is_visible',
        'feature_count',
    ];

    protected $casts = [
        'style_json' => 'array',
        'is_visible' => 'boolean',
        'feature_count' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(GeoWorkbenchProject::class, 'project_id');
    }

    public function features(): HasMany
    {
        return $this->hasMany(GeoWorkbenchFeature::class, 'layer_id');
    }
}
