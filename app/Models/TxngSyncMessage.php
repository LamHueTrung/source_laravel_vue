<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TxngSyncMessage extends Model
{
    protected $table = 'txng_sync_messages';

    protected $fillable = [
        'mapping_profile_id', 'entity_key', 'direction', 'type_code', 'hinh_thuc',
        'request_xml', 'request_at', 'http_status', 'status', 'response_code',
        'response_message', 'message_code_ref', 'result', 'response_xml_from_core',
        'poll_count', 'next_poll_at', 'created_by',
    ];

    protected $casts = [
        'request_at' => 'datetime',
        'next_poll_at' => 'datetime',
    ];

    public function mappingProfile(): BelongsTo
    {
        return $this->belongsTo(TxngMappingProfile::class, 'mapping_profile_id');
    }
}
