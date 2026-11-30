<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    protected $fillable = [
        'code',
        'name_vi',
        'name_en',
        'icon',
        'route_path',
        'parent_id',
        'sort_order',
        'is_menu',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_menu' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'module_id');
    }

    public function actions(): BelongsToMany
    {
        return $this->belongsToMany(Action::class, 'permissions', 'module_id', 'action_id');
    }
}
