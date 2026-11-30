<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemErrorLog extends Model
{
    protected $fillable = [
        'trace_id',
        'error_code',
        'http_status',
        'exception_class',
        'message',
        'file',
        'line',
        'stack_trace',
        'http_method',
        'url',
        'request_payload',
        'user_id',
        'ip_address',
        'user_agent',
        'status',
    ];

    protected $casts = [
        'http_status' => 'integer',
        'line' => 'integer',
        'request_payload' => 'array',
    ];
}
