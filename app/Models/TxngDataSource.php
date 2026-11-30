<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TxngDataSource extends Model
{
    protected $table = 'txng_data_sources';

    protected $fillable = [
        'name', 'driver', 'config_encrypted', 'query_or_endpoint',
        'sample_schema', 'description', 'is_active',
    ];

    protected $casts = [
        'sample_schema' => 'array',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'config_encrypted',
    ];
}
