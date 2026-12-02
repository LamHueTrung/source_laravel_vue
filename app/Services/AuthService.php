<?php

namespace App\Services;

use App\Mail\PasswordOtpMail;
use App\Models\PasswordOtp;
use App\Models\SystemConfig;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly RbacService $rbacService
    ) {}

    public function login(Request $request, string $login, string $password, bool $remember = false): array
    {
        $login = trim($login);

        $user = User::query()
            ->with('roles.permissions:id,code')
            ->where(fn ($q) => $q->where('username', $login)->orWhere('email', $login))
            ->first();
        if (! $user) {
            $this->auditLogService->recordLogin($request, $login, 'failed', null, 'Tài khoản không tồn tại');
            throw ValidationException::withMessages(['login' => ['Thông tin đăng nhập không chính xác.']]);
        }

        if (! $user->is_active) {
            $this->auditLogService->recordLogin($request, $user->username, 'locked', $user->id, 'Tài khoản bị khóa');
            throw ValidationException::withMessages(['login' => ['Tài khoản đã bị vô hiệu hóa.']]);
        }

        if ($user->isLocked()) {
            $this->auditLogService->recordLogin($request, $user->username, 'locked', $user->id, 'Đang bị tạm khóa do đăng nhập sai nhiều lần');
            throw ValidationException::withMessages([
                'login' => ['Tài khoản đang bị tạm khóa đến ' . $user->locked_until->format('H:i d/m/Y') . '.'],
            ]);
        }

        if (! Hash::check($password, $user->password)) {
            $maxAttempts = (int) (SystemConfig::query()->where('key', 'security_max_login_attempts')->value('value') ?? 5);
            $lockMinutes = (int) (SystemConfig::query()->where('key', 'security_lockout_minutes')->value('value') ?? 15);

            $attempts = $user->failed_login_attempts + 1;
            $updates = ['failed_login_attempts' => $attempts];

            if ($attempts >= $maxAttempts) {
                $updates['locked_until'] = now()->addMinutes($lockMinutes);
                $updates['failed_login_attempts'] = 0;
            }

            $user->update($updates);
            $this->auditLogService->recordLogin($request, $user->username, 'failed', $user->id, 'Sai mật khẩu');

            throw ValidationException::withMessages(['login' => ['Thông tin đăng nhập không chính xác.']]);
        }

        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        Auth::login($user, $remember);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $this->auditLogService->recordLogin($request, $user->username, 'success', $user->id);

        return $this->formatUserPayload($user);
    }

    public function logout(Request $request): void
    {
        $this->auditLogService->record($request, 'logout', 'auth');
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    public function sendPasswordOtp(Request $request, string $email): array
    {
        $user = User::query()->select(['id', 'name', 'email', 'username'])->where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages(['email' => ['Không tìm thấy tài khoản với email này.']]);
        }

        $otp = (string) random_int(100000, 999999);
        $expiresMinutes = 10;

        PasswordOtp::query()->where('email', $email)->whereNull('used_at')->delete();
        PasswordOtp::query()->create([
            'email' => $email,
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes($expiresMinutes),
            'ip_address' => $request->ip(),
        ]);

        try {
            Mail::to($user->email)->send(new PasswordOtpMail(
                $otp,
                $user->name ?: $user->username,
                $expiresMinutes
            ));
        } catch (\Throwable $e) {
            Log::error('Gửi email OTP thất bại', [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'email' => ['Không thể gửi email OTP. Vui lòng kiểm tra lại cấu hình máy chủ gửi thư (SMTP).'],
            ]);
        }

        $this->auditLogService->record($request, 'send_otp', 'auth', User::class, $user->id);

        return [
            'message' => 'Mã OTP đã được gửi tới email của bạn và có hiệu lực trong 10 phút.',
            'debug_otp' => app()->environment('local') && config('mail.default') === 'log' ? $otp : null,
        ];
    }

    public function resetPasswordWithOtp(Request $request, string $email, string $otp, string $newPassword): void
    {
        $record = PasswordOtp::query()
            ->where('email', $email)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast() || $record->attempts >= 5) {
            throw ValidationException::withMessages(['otp' => ['Mã OTP không hợp lệ hoặc đã hết hạn.']]);
        }

        if (! Hash::check($otp, $record->otp_hash)) {
            $record->increment('attempts');
            throw ValidationException::withMessages(['otp' => ['Mã OTP không chính xác.']]);
        }

        $user = User::query()->where('email', $email)->firstOrFail();
        $user->update([
            'password' => Hash::make($newPassword),
            'must_change_password' => false,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        $record->update(['used_at' => now()]);
        $this->auditLogService->record($request, 'reset_password', 'auth', User::class, $user->id);
    }

    public function formatUserPayload(User $user): array
    {
        $user->loadMissing('roles:id,code,name,default_route,is_active');

        return [
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $user->avatar_url,
            'locale' => $user->locale ?? 'vi',
            'must_change_password' => $user->must_change_password,
            'two_factor_enabled' => $user->two_factor_enabled_at !== null,
            'is_super_admin' => $user->isSuperAdmin(),
            'is_admin' => $user->isAdmin(),
            'default_route' => $user->getDefaultRoute(),
            'roles' => $user->roles->map(fn ($r) => ['id' => $r->id, 'code' => $r->code, 'name' => $r->name])->values(),
            'permissions' => $user->getPermissionCodes(),
            'menus' => $this->rbacService->getModuleTree(true, $user),
        ];
    }
}
