<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TxngDictionary extends Model
{
    protected $table = 'txng_dictionaries';

    protected $fillable = [
        'category', 'source_value', 'target_code', 'target_name', 'status',
    ];
}
