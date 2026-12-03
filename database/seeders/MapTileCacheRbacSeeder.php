<?php

namespace Database\Seeders;

use App\Models\Action;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class MapTileCacheRbacSeeder extends Seeder
{
    /**
     * Seeder độc lập cho module Quản lý Cache bản đồ — chỉ bổ sung (syncWithoutDetaching),
     * không ảnh hưởng đến dữ liệu phân quyền hiện tại.
     */
    public function run(): void
    {
        $parentModule = Module::query()->where('code', 'system_group')->first();

        $module = Module::query()->updateOrCreate(
            ['code' => 'map_tile_cache'],
            [
                'name_vi' => 'Quản lý Cache bản đồ',
                'name_en' => 'Map Tile Cache',
                'icon' => 'mdi-layers-triple-outline',
                'route_path' => '/map-tile-cache',
                'parent_id' => $parentModule?->id,
                'sort_order' => 9,
                'is_menu' => true,
                'is_active' => true,
            ]
        );

        $actionCodes = ['view', 'update', 'delete'];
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

        $roles = Role::query()->whereIn('code', ['super_admin', 'admin'])->get();
        foreach ($roles as $role) {
            $role->permissions()->syncWithoutDetaching($newPermissionIds);
        }
    }
}
