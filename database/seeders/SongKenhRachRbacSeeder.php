<?php

namespace Database\Seeders;

use App\Models\Action;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class SongKenhRachRbacSeeder extends Seeder
{
    /**
     * Seeder độc lập cho module Sông, Kênh rạch — chỉ bổ sung (syncWithoutDetaching),
     * không ghi đè hay ảnh hưởng đến các module, quyền và vai trò hiện có.
     */
    public function run(): void
    {
        $parentModule = Module::query()->where('code', 'system_group')->first();

        $module = Module::query()->updateOrCreate(
            ['code' => 'song_kenh_rach'],
            [
                'name_vi' => 'Sông, kênh rạch',
                'name_en' => 'Rivers & Canals',
                'icon' => 'mdi-waves',
                'route_path' => '/song-kenh-rach',
                'parent_id' => $parentModule?->id,
                'sort_order' => 8,
                'is_menu' => true,
                'is_active' => true,
            ]
        );

        $actionCodes = ['view', 'create', 'update', 'delete'];
        $actions = Action::query()
            ->whereIn('code', $actionCodes)
            ->get()
            ->keyBy('code');

        $newPermissionIds = [];
        foreach ($actionCodes as $actionCode) {
            $action = $actions->get($actionCode);
            if (! $action) {
                continue;
            }

            $permCode = "{$module->code}.{$action->code}";
            $perm = Permission::query()->updateOrCreate(
                ['code' => $permCode],
                [
                    'module_id' => $module->id,
                    'action_id' => $action->id,
                    'module' => $module->code,
                    'name' => "{$action->name_vi} {$module->name_vi}",
                    'name_en' => "{$action->name_en} {$module->name_en}",
                ]
            );
            $newPermissionIds[] = $perm->id;
        }

        if (empty($newPermissionIds)) {
            return;
        }

        // Chỉ gắn thêm quyền mới vào super_admin và admin (không dùng sync để tránh mất quyền cũ)
        $roles = Role::query()->whereIn('code', ['super_admin', 'admin'])->get();
        foreach ($roles as $role) {
            $role->permissions()->syncWithoutDetaching($newPermissionIds);
        }
    }
}
