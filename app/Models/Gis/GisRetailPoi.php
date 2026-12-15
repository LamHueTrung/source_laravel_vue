<?php

namespace App\Models\Gis;

use Illuminate\Database\Eloquent\Model;

class GisRetailPoi extends Model
{
    protected $connection = 'gis_pgsql';

    protected $table = 'gis_retail_pois';

    protected $fillable = [
        'source',
        'external_id',
        'geom_hash',
        'ten_cua_hang',
        'loai_hinh',
        'ma_so_thue',
        'dia_chi_day_du',
        'ap_khom',
        'xa_phuong',
        'huyen_thi',
        'dien_thoai',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];
}
