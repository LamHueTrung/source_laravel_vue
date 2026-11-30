<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TxngSyncEntity extends Model
{
    protected $table = 'txng_sync_entities';

    protected $fillable = [
        'mapping_profile_id', 'entity_key', 'payload_hash', 'sync_status',
        'core_code', 'last_message_id', 'last_synced_at', 'last_error',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];

    public function mappingProfile(): BelongsTo
    {
        return $this->belongsTo(TxngMappingProfile::class, 'mapping_profile_id');
    }
}
