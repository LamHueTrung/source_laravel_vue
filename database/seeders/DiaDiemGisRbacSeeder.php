<?php

namespace Database\Seeders;

use App\Models\Action;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class DiaDiemGisRbacSeeder extends Seeder
{
    /**
     * Seeder độc lập cho module Quản lý Địa điểm GIS — chỉ bổ sung (syncWithoutDetaching),
     * không ảnh hưởng đến dữ liệu phân quyền hiện tại.
     */
    public function run(): void
    {
        $parentModule = Module::query()->where('code', 'system_group')->first();

        $module = Module::query()->updateOrCreate(
            ['code' => 'dia_diem_gis'],
            [
                'name_vi' => 'Quản lý Địa điểm',
                'name_en' => 'GIS Locations',
                'icon' => 'mdi-map-marker-multiple-outline',
                'route_path' => '/dia-diem-gis',
                'parent_id' => $parentModule?->id,
                'sort_order' => 11,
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
