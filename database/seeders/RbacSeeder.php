<?php

namespace Database\Seeders;

use App\Models\Action;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Actions chuẩn
        $actionsData = [
            ['code' => 'view', 'name_vi' => 'Xem', 'name_en' => 'View', 'sort_order' => 1, 'is_active' => true],
            ['code' => 'create', 'name_vi' => 'Thêm mới', 'name_en' => 'Create', 'sort_order' => 2, 'is_active' => true],
            ['code' => 'update', 'name_vi' => 'Cập nhật', 'name_en' => 'Update', 'sort_order' => 3, 'is_active' => true],
            ['code' => 'delete', 'name_vi' => 'Xóa', 'name_en' => 'Delete', 'sort_order' => 4, 'is_active' => true],
            ['code' => 'manage', 'name_vi' => 'Quản trị', 'name_en' => 'Manage', 'sort_order' => 5, 'is_active' => true],
            ['code' => 'config', 'name_vi' => 'Cấu hình', 'name_en' => 'Configure', 'sort_order' => 6, 'is_active' => true],
            ['code' => 'sync', 'name_vi' => 'Đồng bộ', 'name_en' => 'Sync', 'sort_order' => 7, 'is_active' => true],
            ['code' => 'export', 'name_vi' => 'Xuất dữ liệu', 'name_en' => 'Export', 'sort_order' => 8, 'is_active' => true],
        ];

        $actionMap = [];
        foreach ($actionsData as $item) {
            $action = Action::query()->updateOrCreate(['code' => $item['code']], $item);
            $actionMap[$item['code']] = $action;
        }

        // 2. Seed Cây Modules (Quản trị hệ thống)
        $parentModules = [
            'system_group' => [
                'code' => 'system_group',
                'name_vi' => 'Quản trị hệ thống',
                'name_en' => 'System Administration',
                'icon' => 'mdi-shield-crown-outline',
                'route_path' => null,
                'sort_order' => 1,
                'is_menu' => true,
                'is_active' => true,
            ],
        ];

        $moduleMap = [];
        foreach ($parentModules as $key => $item) {
            $moduleMap[$key] = Module::query()->updateOrCreate(['code' => $item['code']], $item);
        }

        $childModules = [
            // Nhóm Quản trị hệ thống
            ['code' => 'users', 'parent' => 'system_group', 'name_vi' => 'Quản lý tài khoản', 'name_en' => 'Users', 'icon' => 'mdi-account-group-outline', 'route_path' => '/users', 'sort_order' => 1, 'actions' => ['view', 'create', 'update', 'delete']],
            ['code' => 'roles', 'parent' => 'system_group', 'name_vi' => 'Phân quyền động', 'name_en' => 'Roles & Permissions', 'icon' => 'mdi-shield-account-outline', 'route_path' => '/roles', 'sort_order' => 2, 'actions' => ['view', 'create', 'update', 'delete']],
            ['code' => 'modules', 'parent' => 'system_group', 'name_vi' => 'Quản lý Module', 'name_en' => 'Modules', 'icon' => 'mdi-view-grid-outline', 'route_path' => '/system/modules', 'sort_order' => 3, 'actions' => ['view', 'create', 'update', 'delete']],
            ['code' => 'actions', 'parent' => 'system_group', 'name_vi' => 'Quản lý Action', 'name_en' => 'Actions', 'icon' => 'mdi-lightning-bolt-outline', 'route_path' => '/system/actions', 'sort_order' => 4, 'actions' => ['view', 'create', 'update', 'delete']],
            ['code' => 'system', 'parent' => 'system_group', 'name_vi' => 'Cấu hình hệ thống', 'name_en' => 'System Config', 'icon' => 'mdi-cog-outline', 'route_path' => '/system-config', 'sort_order' => 5, 'actions' => ['view', 'config']],
            ['code' => 'security', 'parent' => 'system_group', 'name_vi' => 'An toàn thông tin', 'name_en' => 'Security', 'icon' => 'mdi-shield-lock-outline', 'route_path' => '/security', 'sort_order' => 6, 'actions' => ['view']],
            ['code' => 'don_vi_hanh_chinh', 'parent' => 'system_group', 'name_vi' => 'Đơn vị hành chính', 'name_en' => 'Administrative Units', 'icon' => 'mdi-map-marker-radius-outline', 'route_path' => '/don-vi-hanh-chinh', 'sort_order' => 7, 'actions' => ['view', 'create', 'update', 'delete']],
        ];

        $permissionIds = [];
        foreach ($childModules as $item) {
            $parentModel = $moduleMap[$item['parent']] ?? null;
            $module = Module::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name_vi' => $item['name_vi'],
                    'name_en' => $item['name_en'],
                    'icon' => $item['icon'],
                    'route_path' => $item['route_path'],
                    'parent_id' => $parentModel?->id,
                    'sort_order' => $item['sort_order'],
                    'is_menu' => true,
                    'is_active' => true,
                ]
            );
            $moduleMap[$item['code']] = $module;

            foreach ($item['actions'] as $actionCode) {
                $action = $actionMap[$actionCode] ?? null;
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
                $permissionIds[$permCode] = $perm->id;
            }
        }

        // 3. Seed Vai trò chuẩn
        $superAdminRole = Role::query()->updateOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => 'Quản trị tối cao (Super Admin)',
                'description' => 'Toàn quyền quản trị hệ thống, module, action và phân quyền',
                'default_route' => '/',
                'is_system' => true,
                'is_active' => true,
            ]
        );
        $superAdminRole->permissions()->sync(array_values($permissionIds));

        $adminRole = Role::query()->updateOrCreate(
            ['code' => 'admin'],
            [
                'name' => 'Quản trị viên',
                'description' => 'Quản trị vận hành TXNG, tài khoản và phân quyền đơn vị',
                'default_route' => '/',
                'is_system' => true,
                'is_active' => true,
            ]
        );
        $adminPermCodes = array_filter(
            array_keys($permissionIds),
            fn (string $code): bool => ! str_starts_with($code, 'modules.') && ! str_starts_with($code, 'actions.')
        );
        $adminRole->permissions()->sync(array_values(array_intersect_key($permissionIds, array_flip($adminPermCodes))));

        $operatorRole = Role::query()->updateOrCreate(
            ['code' => 'operator'],
            [
                'name' => 'Vận hành đồng bộ TXNG',
                'description' => 'Cấu hình nguồn dữ liệu, mapping và vận hành đồng bộ TXNG',
                'default_route' => '/sync-monitor',
                'is_system' => false,
                'is_active' => true,
            ]
        );
        $operatorPermCodes = array_filter(
            array_keys($permissionIds),
            fn (string $code): bool => $code === 'dashboard.view' || str_starts_with($code, 'txng')
        );
        $operatorRole->permissions()->sync(array_values(array_intersect_key($permissionIds, array_flip($operatorPermCodes))));
    }
}
