<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);

        $user = $this->authService->login(
            $request,
            $validated['login'],
            $validated['password'],
            (bool) ($validated['remember'] ?? false)
        );

        // Trả về thông tin cần thiết cho giao diện sau khi đăng nhập
        $minimalUser = [
            'id' => $user['id'] ?? null,
            'username' => $user['username'] ?? null,
            'name' => $user['name'] ?? null,
            'email' => $user['email'] ?? null,
            'phone' => $user['phone'] ?? null,
            'avatar_url' => $user['avatar_url'] ?? null,
            'locale' => $user['locale'] ?? 'vi',
            'must_change_password' => (bool) ($user['must_change_password'] ?? false),
            'two_factor_enabled' => (bool) ($user['two_factor_enabled'] ?? false),
            'is_super_admin' => (bool) ($user['is_super_admin'] ?? false),
            'is_admin' => (bool) ($user['is_admin'] ?? false),
            'default_route' => $user['default_route'] ?? '/',
            'roles' => $user['roles'] ?? [],
            'permissions' => $user['permissions'] ?? [],
            'menus' => $user['menus'] ?? [],
        ];

        return ApiResponse::success(
            ['user' => $minimalUser],
            app()->getLocale() === 'en' ? 'Signed in successfully.' : 'Đăng nhập thành công.'
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request);

        return ApiResponse::success(
            null,
            app()->getLocale() === 'en' ? 'Signed out successfully.' : 'Đăng xuất thành công.'
        );
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'user' => $this->authService->formatUserPayload($request->user()),
        ]);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
        ]);

        return response()->json($this->authService->sendPasswordOtp($request, $validated['email']));
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'otp.required' => 'Vui lòng nhập mã OTP.',
            'otp.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        $this->authService->resetPasswordWithOtp(
            $request,
            $validated['email'],
            $validated['otp'],
            $validated['password']
        );

        return response()->json(['message' => 'Đặt lại mật khẩu thành công.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Mật khẩu hiện tại không chính xác.'], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        $this->auditLogService->record($request, 'change_password', 'auth', $user::class, $user->id);

        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }

    public function updateLocale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:vi,en'],
        ]);

        $request->user()->update(['locale' => $validated['locale']]);

        return response()->json(['locale' => $validated['locale']]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username,'.$user->id],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar_url' => ['nullable', 'string', 'max:500'],
            'locale' => ['nullable', 'in:vi,en'],
        ]);

        $old = $user->only(['username', 'name', 'email', 'phone', 'avatar_url', 'locale']);
        $user->update([
            'username' => trim($validated['username']),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'avatar_url' => $validated['avatar_url'] ?? $user->avatar_url,
            'locale' => $validated['locale'] ?? $user->locale ?? 'vi',
        ]);

        $this->auditLogService->record($request, 'update_profile', 'auth', $user::class, $user->id, $old, $user->only(['username', 'name', 'email', 'phone', 'avatar_url', 'locale']));

        return ApiResponse::success(
            ['user' => $this->authService->formatUserPayload($user->fresh())],
            'Cập nhật thông tin cá nhân thành công.'
        );
    }
}
