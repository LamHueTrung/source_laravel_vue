<?php

namespace Database\Seeders;

use App\Models\Action;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class VungDuaRbacSeeder extends Seeder
{
    /**
     * Seeder độc lập cho module Quản lý Vùng dừa — chỉ bổ sung (syncWithoutDetaching),
     * không ảnh hưởng đến dữ liệu phân quyền hiện tại.
     */
    public function run(): void
    {
        $parentModule = Module::query()->where('code', 'system_group')->first();

        $module = Module::query()->updateOrCreate(
            ['code' => 'vung_dua'],
            [
                'name_vi' => 'Quản lý Vùng dừa',
                'name_en' => 'Coconut Zones',
                'icon' => 'mdi-palm-tree',
                'route_path' => '/vung-dua',
                'parent_id' => $parentModule?->id,
                'sort_order' => 10,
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

        $roles = Role::query()->whereIn('code', ['super_admin', 'admin'])->get();
        foreach ($roles as $role) {
            $role->permissions()->syncWithoutDetaching($newPermissionIds);
        }
    }
}
