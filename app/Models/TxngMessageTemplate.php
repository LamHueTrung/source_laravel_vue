<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TxngMessageTemplate extends Model
{
    protected $table = 'txng_message_templates';

    protected $fillable = [
        'type_code', 'name', 'domain_group', 'depends_on_type_code',
        'xml_template', 'xsd_content', 'description', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
