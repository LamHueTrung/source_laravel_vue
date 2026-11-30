<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TwoFactorAuthController extends Controller
{
    public function __construct(private readonly TwoFactorAuthService $twoFactor) {}

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'enabled' => (bool) $user->two_factor_enabled,
            'enabled_at' => $user->two_factor_enabled_at,
        ]);
    }

    public function setup(Request $request): JsonResponse
    {
        $user = $request->user();
        $secret = $this->twoFactor->generateSecret();
        $otpAuthUri = $this->twoFactor->getOtpAuthUri($user, $secret);

        return response()->json([
            'secret' => $secret,
            'otpauth_uri' => $otpAuthUri,
        ]);
    }

    public function enable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'secret' => ['required', 'string', 'min:16', 'max:64'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        if (! $this->twoFactor->verifyCode($validated['secret'], $validated['code'])) {
            return response()->json(['message' => 'Mã xác thực 2FA không chính xác.'], 422);
        }

        $recoveryCodes = $this->twoFactor->enableForUser($request->user(), $validated['secret']);

        return response()->json([
            'message' => 'Đã bật xác thực 2 lớp (2FA) thành công.',
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    public function disable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Mật khẩu hiện tại không đúng.'], 422);
        }

        $this->twoFactor->disableForUser($user);

        return response()->json(['message' => 'Đã tắt xác thực 2 lớp (2FA).']);
    }

    public function verifyStepUp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:20'],
        ]);

        $user = $request->user();
        if (! $this->twoFactor->verifyUserCode($user, $validated['code'])) {
            return response()->json(['message' => 'Mã 2FA hoặc mã khôi phục không hợp lệ.'], 422);
        }

        $this->twoFactor->markStepUpVerified($user);

        return response()->json(['message' => 'Xác thực bước 2 thành công.']);
    }
}
