<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Action;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActionController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Action::query()
            ->select(['id', 'code', 'name_vi', 'name_en', 'sort_order', 'is_active', 'description', 'updated_at'])
            ->withCount('permissions')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name_vi', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('all')) {
            return response()->json([
                'data' => $query->where('is_active', true)->get(),
            ]);
        }

        return response()->json($query->paginate(min(max((int) $request->query('per_page', 20), 5), 100)));
    }

    public function show(Action $action): JsonResponse
    {
        return response()->json(['data' => $action]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', 'unique:actions,code'],
            'name_vi' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string'],
        ]);

        $action = Action::query()->create($validated);
        $this->auditLogService->record($request, 'create', 'actions', Action::class, $action->id, null, $action->only(['code', 'name_vi']));

        return response()->json(['message' => 'Tạo action thành công.', 'data' => $action], 201);
    }

    public function update(Request $request, Action $action): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', 'unique:actions,code,'.$action->id],
            'name_vi' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string'],
        ]);

        $old = $action->only(['code', 'name_vi', 'is_active']);
        $action->update($validated);
        $this->auditLogService->record($request, 'update', 'actions', Action::class, $action->id, $old, $action->only(['code', 'name_vi', 'is_active']));

        return response()->json(['message' => 'Cập nhật action thành công.', 'data' => $action]);
    }

    public function destroy(Request $request, Action $action): JsonResponse
    {
        if ($action->permissions()->whereHas('roles')->exists()) {
            return response()->json(['message' => 'Không thể xóa action đang được sử dụng trong phân quyền của vai trò.'], 422);
        }

        $old = $action->only(['id', 'code', 'name_vi']);
        $action->permissions()->delete();
        $action->delete();
        $this->auditLogService->record($request, 'delete', 'actions', Action::class, $old['id'], $old, null);

        return response()->json(['message' => 'Xóa action thành công.']);
    }
}
