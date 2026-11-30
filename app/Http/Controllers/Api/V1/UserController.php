<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $isSuperAdmin = $request->user()?->isSuperAdmin() ?? false;
        $search = trim((string) $request->query('search', ''));
        $perPage = min(max((int) $request->query('per_page', 15), 5), 100);
        $roleId = $request->query('role_id');

        $users = User::query()
            ->select([
                'id', 'username', 'name', 'email', 'phone', 'province_code', 'ward_code', 'avatar_url',
                'is_active', 'must_change_password', 'failed_login_attempts',
                'locked_until', 'last_login_at', 'last_login_ip', 'created_at',
            ])
            ->with('roles:id,code,name')
            ->when(! $isSuperAdmin, fn ($q) => $q->whereDoesntHave('roles', fn ($r) => $r->where('code', 'super_admin')))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('username', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when($roleId, fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('roles.id', (int) $roleId)))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN)))
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($users);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        if ($user->isSuperAdmin() && ! $request->user()?->isSuperAdmin()) {
            return response()->json(['message' => 'Bạn không có quyền xem tài khoản này.'], 403);
        }

        return response()->json(['data' => $user->load('roles:id,code,name')]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'province_code' => ['nullable', 'string', 'max:50'],
            'ward_code' => ['nullable', 'string', 'max:50'],
            'avatar_url' => ['nullable', 'string', 'max:500'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()],
            'is_active' => ['boolean'],
            'must_change_password' => ['boolean'],
            'role_ids' => ['array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        if (! $request->user()?->isSuperAdmin() && $this->containsSuperAdminRole($validated['role_ids'] ?? [])) {
            return response()->json(['message' => 'Bạn không có quyền gán vai trò Quản trị tối cao.'], 403);
        }

        $user = User::query()->create([
            'username' => $validated['username'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'province_code' => $validated['province_code'] ?? null,
            'ward_code' => $validated['ward_code'] ?? null,
            'avatar_url' => $validated['avatar_url'] ?? null,
            'password' => $validated['password'],
            'is_active' => $validated['is_active'] ?? true,
            'must_change_password' => $validated['must_change_password'] ?? false,
        ]);

        if (! empty($validated['role_ids'])) {
            $user->roles()->sync($validated['role_ids']);
        }

        $this->auditLogService->record($request, 'create', 'users', User::class, $user->id, null, $user->only(['username', 'name', 'email', 'is_active']));

        return response()->json(['data' => $user->load('roles:id,code,name'), 'message' => 'Tạo tài khoản thành công.'], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if ($user->isSuperAdmin() && ! $request->user()?->isSuperAdmin()) {
            return response()->json(['message' => 'Bạn không có quyền chỉnh sửa tài khoản Quản trị tối cao.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'province_code' => ['nullable', 'string', 'max:50'],
            'ward_code' => ['nullable', 'string', 'max:50'],
            'avatar_url' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', Password::min(8)->mixedCase()->numbers()],
            'is_active' => ['boolean'],
            'must_change_password' => ['boolean'],
            'role_ids' => ['array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        if (! $request->user()?->isSuperAdmin() && $this->containsSuperAdminRole($validated['role_ids'] ?? [])) {
            return response()->json(['message' => 'Bạn không có quyền gán vai trò Quản trị tối cao.'], 403);
        }

        $old = $user->only(['name', 'email', 'phone', 'is_active']);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'province_code' => array_key_exists('province_code', $validated) ? $validated['province_code'] : $user->province_code,
            'ward_code' => array_key_exists('ward_code', $validated) ? $validated['ward_code'] : $user->ward_code,
            'avatar_url' => array_key_exists('avatar_url', $validated) ? $validated['avatar_url'] : $user->avatar_url,
            'is_active' => $validated['is_active'] ?? $user->is_active,
            'must_change_password' => $validated['must_change_password'] ?? $user->must_change_password,
        ];
        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);
        if (array_key_exists('role_ids', $validated)) {
            $user->roles()->sync($validated['role_ids']);
        }

        $this->auditLogService->record($request, 'update', 'users', User::class, $user->id, $old, $user->only(['name', 'email', 'phone', 'is_active']));

        return response()->json(['data' => $user->load('roles:id,code,name'), 'message' => 'Cập nhật tài khoản thành công.']);
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json(['message' => 'Không thể tự khóa tài khoản đang đăng nhập.'], 422);
        }

        if ($user->isSuperAdmin() && ! $request->user()?->isSuperAdmin()) {
            return response()->json(['message' => 'Bạn không có quyền thay đổi trạng thái tài khoản Quản trị tối cao.'], 403);
        }

        $old = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);
        $this->auditLogService->record($request, 'toggle_active', 'users', User::class, $user->id, $old, ['is_active' => $user->is_active]);

        return response()->json([
            'data' => $user->load('roles:id,code,name'),
            'message' => $user->is_active ? 'Đã kích hoạt tài khoản.' : 'Đã vô hiệu hóa tài khoản.',
        ]);
    }

    public function unlock(Request $request, User $user): JsonResponse
    {
        if ($user->isSuperAdmin() && ! $request->user()?->isSuperAdmin()) {
            return response()->json(['message' => 'Bạn không có quyền mở khóa tài khoản Quản trị tối cao.'], 403);
        }

        $user->update([
            'locked_until' => null,
            'failed_login_attempts' => 0,
        ]);
        $this->auditLogService->record($request, 'unlock', 'users', User::class, $user->id);

        return response()->json([
            'data' => $user->load('roles:id,code,name'),
            'message' => 'Đã mở khóa tài khoản thành công.',
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json(['message' => 'Không thể tự xóa tài khoản đang đăng nhập.'], 422);
        }

        if ($user->isSuperAdmin() && ! $request->user()?->isSuperAdmin()) {
            return response()->json(['message' => 'Bạn không có quyền xóa tài khoản Quản trị tối cao.'], 403);
        }

        $old = $user->only(['id', 'username', 'email']);
        $user->delete();

        $this->auditLogService->record($request, 'delete', 'users', User::class, $old['id'], $old, null);

        return response()->json(['message' => 'Xóa tài khoản thành công.']);
    }

    private function containsSuperAdminRole(array $roleIds): bool
    {
        if (empty($roleIds)) {
            return false;
        }

        return Role::query()
            ->whereIn('id', $roleIds)
            ->where('code', 'super_admin')
            ->exists();
    }
}
