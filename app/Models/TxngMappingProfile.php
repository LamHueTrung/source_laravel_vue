<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TxngMappingProfile extends Model
{
    protected $table = 'txng_mapping_profiles';

    protected $fillable = [
        'name', 'connection_id', 'data_source_id', 'message_template_id',
        'key_field', 'filter_rules', 'field_mappings', 'is_active',
    ];

    protected $casts = [
        'filter_rules' => 'array',
        'field_mappings' => 'array',
        'is_active' => 'boolean',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(TxngConnection::class, 'connection_id');
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(TxngDataSource::class, 'data_source_id');
    }

    public function messageTemplate(): BelongsTo
    {
        return $this->belongsTo(TxngMessageTemplate::class, 'message_template_id');
    }
}
