<?php

namespace App\Models\Gis;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GisBridgeLoad extends Model
{
    protected $connection = 'gis_pgsql';

    protected $table = 'gis_bridge_loads';

    protected $fillable = [
        'source',
        'external_id',
        'bridge_id',
        'ten_cau',
        'tuyen_duong_song',
        'tai_trong_tan',
        'tinh_khong_ngang_m',
        'tinh_khong_cao_m',
        'van_ban_cong_bo',
        'ngay_cong_bo',
        'spatial_match_distance_m',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
        'ngay_cong_bo' => 'date',
    ];

    public function bridge(): BelongsTo
    {
        return $this->belongsTo(GisRoadBridge::class, 'bridge_id');
    }
}
