<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiaDiemGis extends Model
{
    protected $table = 'dia_diem_gis';

    protected $fillable = [
        'ma_dia_diem',
        'ten_dia_diem',
        'loai_dia_diem',
        'mau_sac',
        'dia_chi',
        'province_code',
        'dien_tich_m2',
        'chu_vi_m',
        'hien_thi_ban_do',
        'trang_thai',
        'geometry_type',
        'polygon',
        'toado',
        'ghi_chu',
        'hinh_anh',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'dien_tich_m2' => 'float',
        'chu_vi_m' => 'float',
        'hien_thi_ban_do' => 'boolean',
        'hinh_anh' => 'array',
    ];
}
