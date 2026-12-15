<?php

namespace App\Models\Gis;

use Illuminate\Database\Eloquent\Model;

class GisBuilding extends Model
{
    protected $connection = 'gis_pgsql';

    protected $table = 'gis_buildings';

    protected $fillable = [
        'source',
        'external_id',
        'geom_hash',
        'confidence',
        'area_m2',
        'height_m',
        'building_class',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];
}
