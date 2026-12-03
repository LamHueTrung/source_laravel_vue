<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SongKenhRach extends Model
{
    protected $table = 'song_kenh_rachs';

    protected $fillable = [
        'osm_uid',
        'ma_tuyen',
        'ten_tuyen',
        'loai_thuy_he',
        'cap_quan_ly',
        'province_code',
        'chieu_dai_m',
        'be_rong_m',
        'dien_tich_m2',
        'trang_thai',
        'geometry_type',
        'polygon',
        'toado',
        'osm_tags',
        'ghi_chu',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'chieu_dai_m' => 'float',
        'be_rong_m' => 'float',
        'dien_tich_m2' => 'float',
        'osm_tags' => 'array',
    ];
}
