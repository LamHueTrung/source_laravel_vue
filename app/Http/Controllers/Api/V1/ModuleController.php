<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\AuditLogService;
use App\Services\RbacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function __construct(
        private readonly RbacService $rbacService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Module::query()
            ->select(['id', 'code', 'name_vi', 'name_en', 'icon', 'route_path', 'parent_id', 'sort_order', 'is_menu', 'is_active', 'description', 'updated_at'])
            ->with([
                'parent:id,code,name_vi',
                'permissions:id,module_id,action_id,code',
            ])
            ->withCount('permissions')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name_vi', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('route_path', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json($query->paginate(min(max((int) $request->query('per_page', 20), 5), 100)));
    }

    public function tree(Request $request): JsonResponse
    {
        $onlyMenu = filter_var($request->query('only_menu', false), FILTER_VALIDATE_BOOLEAN);

        return response()->json([
            'data' => $this->rbacService->getModuleTree($onlyMenu),
        ]);
    }

    public function show(Module $module): JsonResponse
    {
        $module->load(['parent:id,code,name_vi', 'permissions:id,module_id,action_id,code']);

        return response()->json([
            'data' => array_merge($module->toArray(), [
                'action_ids' => $module->permissions->pluck('action_id')->filter()->values()->all(),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9._-]+$/', 'unique:modules,code'],
            'name_vi' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'icon' => ['nullable', 'string', 'max:80'],
            'route_path' => ['nullable', 'string', 'max:150'],
            'parent_id' => ['nullable', 'integer', 'exists:modules,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_menu' => ['boolean'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string'],
            'action_ids' => ['array'],
            'action_ids.*' => ['integer', 'exists:actions,id'],
        ]);

        $actionIds = $validated['action_ids'] ?? null;
        unset($validated['action_ids']);

        $module = Module::query()->create($validated);

        if (is_array($actionIds)) {
            $this->rbacService->syncModulePermissions($module, $actionIds);
        }

        $this->auditLogService->record($request, 'create', 'modules', Module::class, $module->id, null, $module->only(['code', 'name_vi', 'parent_id']));

        return response()->json([
            'message' => 'Tạo module thành công.',
            'data' => $module->load('permissions:id,module_id,action_id,code'),
        ], 201);
    }

    public function update(Request $request, Module $module): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9._-]+$/', 'unique:modules,code,'.$module->id],
            'name_vi' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'icon' => ['nullable', 'string', 'max:80'],
            'route_path' => ['nullable', 'string', 'max:150'],
            'parent_id' => ['nullable', 'integer', 'exists:modules,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_menu' => ['boolean'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string'],
            'action_ids' => ['array'],
            'action_ids.*' => ['integer', 'exists:actions,id'],
        ]);

        $parentId = $validated['parent_id'] ?? null;
        if ($this->rbacService->hasCyclicParent($module->id, $parentId)) {
            return response()->json(['message' => 'Module cha không hợp lệ (tạo vòng lặp phân cấp).'], 422);
        }

        $actionIds = $validated['action_ids'] ?? null;
        unset($validated['action_ids']);

        $old = $module->only(['code', 'name_vi', 'parent_id', 'is_active']);
        $module->update($validated);

        if (is_array($actionIds)) {
            $this->rbacService->syncModulePermissions($module, $actionIds);
        }

        $this->auditLogService->record($request, 'update', 'modules', Module::class, $module->id, $old, $module->only(['code', 'name_vi', 'parent_id', 'is_active']));

        return response()->json([
            'message' => 'Cập nhật module thành công.',
            'data' => $module->load('permissions:id,module_id,action_id,code'),
        ]);
    }

    public function syncActions(Request $request, Module $module): JsonResponse
    {
        $validated = $request->validate([
            'action_ids' => ['required', 'array'],
            'action_ids.*' => ['integer', 'exists:actions,id'],
        ]);

        $this->rbacService->syncModulePermissions($module, $validated['action_ids']);
        $this->auditLogService->record($request, 'sync_actions', 'modules', Module::class, $module->id, null, ['action_ids' => $validated['action_ids']]);

        return response()->json([
            'message' => 'Đồng bộ danh sách action cho module thành công.',
            'data' => $module->load('permissions:id,module_id,action_id,code'),
        ]);
    }

    public function destroy(Request $request, Module $module): JsonResponse
    {
        if ($module->children()->exists()) {
            return response()->json(['message' => 'Không thể xóa module đang có module con.'], 422);
        }

        $old = $module->only(['id', 'code', 'name_vi']);
        $module->permissions()->delete();
        $module->delete();

        $this->auditLogService->record($request, 'delete', 'modules', Module::class, $old['id'], $old, null);

        return response()->json(['message' => 'Xóa module thành công.']);
    }
}
