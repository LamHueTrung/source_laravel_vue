<?php

namespace App\Models\Gis;

use Illuminate\Database\Eloquent\Model;

class GisPlanningZone extends Model
{
    protected $connection = 'gis_pgsql';

    protected $table = 'gis_planning_zones';

    protected $fillable = [
        'source',
        'external_id',
        'geom_hash',
        'ma_quy_hoach',
        'ten_khu_vuc',
        'loai_quy_hoach',
        'chi_gioi_xay_dung',
        'don_vi_hanh_chinh',
        'nam_phe_duyet',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];
}
