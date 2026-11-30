<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IpBlock extends Model
{
    protected $fillable = [
        'ip_address',
        'reason',
        'attempts',
        'blocked_until',
        'is_permanent',
        'created_by',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'blocked_until' => 'datetime',
        'is_permanent' => 'boolean',
    ];
}
