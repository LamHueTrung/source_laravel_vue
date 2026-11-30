<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TxngConnection extends Model
{
    protected $table = 'txng_connections';

    protected $fillable = [
        'name', 'province_code', 'province_name', 'environment', 'base_url',
        'key_id', 'sender_tax_code', 'sender_name', 'private_key_path', 'public_key_path',
        'callback_username', 'callback_password_encrypted', 'vn2000_meridian',
        'province_bounds', 'is_active', 'last_ping_at', 'last_ping_status',
    ];

    protected $casts = [
        'province_bounds' => 'array',
        'vn2000_meridian' => 'float',
        'is_active' => 'boolean',
        'last_ping_at' => 'datetime',
    ];

    protected $hidden = [
        'callback_password_encrypted',
    ];
}
