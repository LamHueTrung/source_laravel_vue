<?php

namespace App\Services;

use App\Models\TwoFactorRecoveryCode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TwoFactorAuthService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public function getOtpAuthUri(User $user, string $secret): string
    {
        $issuer = rawurlencode((string) config('app.name', 'BaseSystem'));
        $account = rawurlencode($user->email ?? $user->username ?? (string) $user->id);

        return "otpauth://totp/{$issuer}:{$account}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    }

    public function verifyCode(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $timeSlice = (int) floor(time() / 30);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->calculateTotp($secret, $timeSlice + $i), $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function enableForUser(User $user, string $plainSecret): array
    {
        $user->forceFill([
            'two_factor_enabled' => true,
            'two_factor_secret' => Crypt::encryptString($plainSecret),
            'two_factor_enabled_at' => now(),
        ])->save();

        return $this->regenerateRecoveryCodes($user);
    }

    public function disableForUser(User $user): void
    {
        $user->forceFill([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_enabled_at' => null,
        ])->save();

        TwoFactorRecoveryCode::query()->where('user_id', $user->id)->delete();
        Cache::forget("2fa:step_up:{$user->id}");
    }

    public function verifyUserCode(User $user, string $code): bool
    {
        if (! $user->two_factor_enabled || ! $user->two_factor_secret) {
            return false;
        }

        $secret = Crypt::decryptString($user->two_factor_secret);
        if ($this->verifyCode($secret, $code)) {
            return true;
        }

        // Thử kiểm tra recovery code
        $codes = TwoFactorRecoveryCode::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->get();

        foreach ($codes as $recovery) {
            if (Hash::check(strtoupper(trim($code)), $recovery->code_hash)) {
                $recovery->forceFill(['used_at' => now()])->save();

                return true;
            }
        }

        return false;
    }

    public function markStepUpVerified(User $user): void
    {
        $minutes = (int) config('security.two_factor_step_up_minutes', 15);
        Cache::put("2fa:step_up:{$user->id}", true, now()->addMinutes($minutes));
    }

    /**
     * @return array<int, string>
     */
    public function regenerateRecoveryCodes(User $user, int $count = 8): array
    {
        TwoFactorRecoveryCode::query()->where('user_id', $user->id)->delete();

        $plainCodes = [];
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(Str::random(4).'-'.Str::random(4));
            $plainCodes[] = $code;
            TwoFactorRecoveryCode::query()->create([
                'user_id' => $user->id,
                'code_hash' => Hash::make($code),
            ]);
        }

        return $plainCodes;
    }

    private function calculateTotp(string $base32Secret, int $timeSlice): string
    {
        $secretKey = $this->base32Decode($base32Secret);
        $time = pack('N*', 0).pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $time, $secretKey, true);
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($truncated % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $binary = '';
        for ($i = 0, $len = strlen($secret); $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $secret[$i]);
            if ($pos !== false) {
                $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
            }
        }

        $output = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr((int) bindec($byte));
            }
        }

        return $output;
    }
}
