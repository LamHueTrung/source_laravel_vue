<?php

namespace App\Models\Gis;

use Illuminate\Database\Eloquent\Model;

class GisSyncLog extends Model
{
    protected $connection = 'gis_pgsql';

    protected $table = 'gis_sync_logs';

    protected $fillable = [
        'layer_name',
        'source',
        'status',
        'fetched_count',
        'upserted_count',
        'duration_ms',
        'error_message',
        'meta',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];
}
