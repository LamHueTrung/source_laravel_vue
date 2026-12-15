<?php

namespace App\Models\Gis;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GisRoadBridge extends Model
{
    protected $connection = 'gis_pgsql';

    protected $table = 'gis_roads_bridges';

    protected $fillable = [
        'source',
        'external_id',
        'geom_hash',
        'feature_type',
        'ten_tuyen_cau',
        'cap_duong',
        'chieu_dai_m',
        'be_rong_m',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    public function bridgeLoads(): HasMany
    {
        return $this->hasMany(GisBridgeLoad::class, 'bridge_id');
    }
}
