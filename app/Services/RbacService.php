<?php

namespace App\Services;

use App\Models\Action;
use App\Models\Module;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Collection;

class RbacService
{
    /**
     * Đồng bộ danh sách Permission của 1 Module theo danh sách action_ids được chọn.
     * - Giữ nguyên ID các permission đang tồn tại để không làm mất phân quyền của các Role.
     * - Tạo mới các cặp (module, action) chưa có.
     * - Xóa các permission thuộc module này không còn trong danh sách actionIds.
     */
    public function syncModulePermissions(Module $module, array $actionIds): void
    {
        $cleanActionIds = array_values(array_unique(array_map('intval', $actionIds)));

        $actions = Action::query()
            ->select(['id', 'code', 'name_vi', 'name_en'])
            ->whereIn('id', $cleanActionIds)
            ->get()
            ->keyBy('id');

        $keptIds = [];
        foreach ($cleanActionIds as $actionId) {
            $action = $actions->get($actionId);
            if (! $action) {
                continue;
            }

            $code = "{$module->code}.{$action->code}";
            $perm = Permission::query()->updateOrCreate(
                ['code' => $code],
                [
                    'module_id' => $module->id,
                    'action_id' => $action->id,
                    'module' => $module->code,
                    'name' => "{$action->name_vi} {$module->name_vi}",
                    'name_en' => ($action->name_en ?: $action->name_vi).' '.($module->name_en ?: $module->name_vi),
                ]
            );
            $keptIds[] = $perm->id;
        }

        Permission::query()
            ->where('module_id', $module->id)
            ->when(! empty($keptIds), fn ($q) => $q->whereNotIn('id', $keptIds))
            ->delete();
    }

    /**
     * Kiểm tra gán parentId cho moduleId có tạo vòng lặp cha-con hay không.
     */
    public function hasCyclicParent(int $moduleId, ?int $parentId): bool
    {
        if ($parentId === null) {
            return false;
        }
        if ($moduleId === $parentId) {
            return true;
        }

        $parents = Module::query()->pluck('parent_id', 'id');
        $cursor = $parentId;
        $visited = [$moduleId => true];

        while ($cursor !== null) {
            if (isset($visited[$cursor])) {
                return true;
            }
            $visited[$cursor] = true;
            $cursor = $parents->get($cursor);
        }

        return false;
    }

    /**
     * Xây dựng cây Module (dùng cho Sidebar động hoặc Dropdown chọn Module cha).
     * Nếu truyền $forUser (không phải super_admin), lọc đệ quy chỉ giữ các module user có quyền xem.
     */
    public function getModuleTree(bool $onlyMenu = false, ?User $forUser = null): array
    {
        $query = Module::query()
            ->select(['id', 'code', 'name_vi', 'name_en', 'icon', 'route_path', 'parent_id', 'sort_order', 'is_menu', 'is_active'])
            ->with(['permissions:id,module_id,code'])
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($onlyMenu) {
            $query->where('is_active', true)->where('is_menu', true);
        }

        $modules = $query->get();

        $isSuperAdmin = $forUser !== null && $forUser->isSuperAdmin();
        $allowedPermissions = ($forUser !== null && ! $isSuperAdmin)
            ? array_flip($forUser->getPermissionCodes())
            : null;

        return $this->buildModuleBranch($modules, null, $allowedPermissions);
    }

    /**
     * Trả về cây Module kèm danh sách Permission (đã gắn Action) cho màn hình Phân quyền.
     */
    public function getPermissionTree(): array
    {
        $modules = Module::query()
            ->select(['id', 'code', 'name_vi', 'name_en', 'icon', 'route_path', 'parent_id', 'sort_order', 'is_active'])
            ->with([
                'permissions' => fn ($q) => $q
                    ->select(['id', 'module_id', 'action_id', 'code', 'module', 'name', 'name_en'])
                    ->with('action:id,code,name_vi,name_en,sort_order')
                    ->orderBy('id'),
            ])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $this->buildPermissionBranch($modules, null);
    }

    private function buildModuleBranch(Collection $modules, ?int $parentId, ?array $allowedPermissions): array
    {
        $branch = [];

        foreach ($modules->where('parent_id', $parentId) as $module) {
            $children = $this->buildModuleBranch($modules, $module->id, $allowedPermissions);

            if ($allowedPermissions !== null) {
                $modulePermCodes = $module->permissions->pluck('code')->all();
                $hasDirectAccess = false;

                if (empty($modulePermCodes) && $module->route_path !== null) {
                    $hasDirectAccess = true;
                } else {
                    foreach ($modulePermCodes as $code) {
                        if (isset($allowedPermissions[$code])) {
                            $hasDirectAccess = true;
                            break;
                        }
                    }
                }

                if (! $hasDirectAccess && empty($children)) {
                    continue;
                }
            }

            $branch[] = [
                'id' => $module->id,
                'code' => $module->code,
                'name_vi' => $module->name_vi,
                'name_en' => $module->name_en,
                'icon' => $module->icon,
                'route_path' => $module->route_path,
                'parent_id' => $module->parent_id,
                'sort_order' => $module->sort_order,
                'children' => $children,
            ];
        }

        return $branch;
    }

    private function buildPermissionBranch(Collection $modules, ?int $parentId): array
    {
        $branch = [];

        foreach ($modules->where('parent_id', $parentId) as $module) {
            $children = $this->buildPermissionBranch($modules, $module->id);
            $perms = $module->permissions
                ->sortBy(fn (Permission $p) => $p->action?->sort_order ?? 999)
                ->map(fn (Permission $p) => [
                    'id' => $p->id,
                    'code' => $p->code,
                    'name' => $p->name,
                    'name_en' => $p->name_en,
                    'action_code' => $p->action?->code,
                    'action_name_vi' => $p->action?->name_vi ?? $p->name,
                    'action_name_en' => $p->action?->name_en ?? $p->name_en ?? $p->name,
                ])
                ->values()
                ->all();

            if (empty($perms) && empty($children)) {
                continue;
            }

            $branch[] = [
                'id' => $module->id,
                'code' => $module->code,
                'name_vi' => $module->name_vi,
                'name_en' => $module->name_en,
                'icon' => $module->icon,
                'route_path' => $module->route_path,
                'permissions' => $perms,
                'children' => $children,
            ];
        }

        return $branch;
    }
}
