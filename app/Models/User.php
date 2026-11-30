<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'name',
        'email',
        'phone',
        'province_code',
        'ward_code',
        'avatar_url',
        'password',
        'is_active',
        'must_change_password',
        'two_factor_secret',
        'two_factor_enabled_at',
        'last_login_at',
        'last_login_ip',
        'failed_login_attempts',
        'locked_until',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'two_factor_enabled_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    public function isSuperAdmin(): bool
    {
        $this->loadMissing('roles:id,code');

        return $this->roles->contains('code', 'super_admin');
    }

    public function isAdmin(): bool
    {
        $this->loadMissing('roles:id,code');

        return $this->roles->contains(fn (Role $role) => in_array($role->code, ['super_admin', 'admin'], true));
    }

    public function getDefaultRoute(): string
    {
        $this->loadMissing('roles:id,code,default_route');

        $route = $this->roles
            ->pluck('default_route')
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->first();

        return $route ?: '/';
    }

    public function getPermissionCodes(): array
    {
        if ($this->isSuperAdmin()) {
            return Permission::query()->pluck('code')->all();
        }

        return $this->roles
            ->where('is_active', true)
            ->loadMissing('permissions:id,code')
            ->flatMap(fn (Role $role) => $role->permissions->pluck('code'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Kiểm tra quyền (hỗ trợ OR bằng dấu '|', VD: 'users.view|roles.view').
     */
    public function hasPermission(string $permissionExpression): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $codes = $this->getPermissionCodes();
        $required = array_filter(array_map('trim', explode('|', $permissionExpression)));

        foreach ($required as $code) {
            if ($code === '*' || in_array($code, $codes, true)) {
                return true;
            }
        }

        return false;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}
