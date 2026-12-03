<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VungDua extends Model
{
    protected $table = 'vung_duas';

    protected $fillable = [
        'source_fid',
        'ma_vung',
        'ten_vung',
        'classification',
        'province_code',
        'dien_tich_ha',
        'trang_thai',
        'geometry_type',
        'polygon',
        'toado',
        'source_properties',
        'ghi_chu',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'dien_tich_ha' => 'float',
        'source_properties' => 'array',
    ];
}
