<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogService;
use App\Services\RbacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly RbacService $rbacService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $isSuperAdmin = $request->user()?->isSuperAdmin() ?? false;
        $search = trim((string) $request->query('search', ''));

        $roles = Role::query()
            ->select(['id', 'code', 'name', 'description', 'default_route', 'is_system', 'is_active', 'created_at'])
            ->with('permissions:id,code,module,name')
            ->withCount('users')
            ->when(! $isSuperAdmin, fn ($q) => $q->where('code', '!=', 'super_admin'))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $roles]);
    }

    public function permissions(): JsonResponse
    {
        $permissions = Permission::query()
            ->select(['id', 'code', 'module_id', 'action_id', 'module', 'name', 'name_en', 'description'])
            ->orderBy('module')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $permissions]);
    }

    public function permissionTree(): JsonResponse
    {
        return response()->json([
            'data' => $this->rbacService->getPermissionTree(),
        ]);
    }

    public function show(Request $request, Role $role): JsonResponse
    {
        if ($role->code === 'super_admin' && ! $request->user()?->isSuperAdmin()) {
            return response()->json(['message' => 'Bạn không có quyền xem vai trò này.'], 403);
        }

        return response()->json([
            'data' => $role->load('permissions:id,code,module,name'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:roles,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'default_route' => ['nullable', 'string', 'max:150'],
            'is_active' => ['boolean'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role = Role::query()->create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'default_route' => $validated['default_route'] ?? '/',
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $role->permissions()->sync($validated['permission_ids'] ?? []);
        $this->auditLogService->record($request, 'create', 'roles', Role::class, $role->id, null, $role->only(['code', 'name', 'default_route']));

        return response()->json(['data' => $role->load('permissions:id,code,module,name'), 'message' => 'Tạo vai trò thành công.'], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        if ($role->code === 'super_admin' && ! $request->user()?->isSuperAdmin()) {
            return response()->json(['message' => 'Bạn không có quyền chỉnh sửa vai trò Quản trị tối cao.'], 403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('roles', 'code')->ignore($role->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'default_route' => ['nullable', 'string', 'max:150'],
            'is_active' => ['boolean'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $old = $role->only(['code', 'name', 'default_route', 'is_active']);
        $role->update([
            'code' => $role->is_system ? $role->code : $validated['code'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'default_route' => $validated['default_route'] ?? $role->default_route,
            'is_active' => $role->is_system ? true : ($validated['is_active'] ?? $role->is_active),
        ]);

        if (array_key_exists('permission_ids', $validated)) {
            $role->permissions()->sync($validated['permission_ids']);
        }

        $this->auditLogService->record($request, 'update', 'roles', Role::class, $role->id, $old, $role->only(['code', 'name', 'default_route', 'is_active']));

        return response()->json(['data' => $role->load('permissions:id,code,module,name'), 'message' => 'Cập nhật phân quyền thành công.']);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        if ($role->is_system) {
            return response()->json(['message' => 'Không thể xóa vai trò mặc định của hệ thống.'], 422);
        }

        if ($role->users()->exists()) {
            return response()->json(['message' => 'Không thể xóa vai trò đang được gán cho tài khoản.'], 422);
        }

        $old = $role->only(['id', 'code', 'name']);
        $role->delete();
        $this->auditLogService->record($request, 'delete', 'roles', Role::class, $old['id'], $old, null);

        return response()->json(['message' => 'Xóa vai trò thành công.']);
    }
}
