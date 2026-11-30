<?php

namespace App\Services;

use App\Models\IpBlock;
use Illuminate\Support\Facades\Cache;

class SecurityGuardService
{
    public function isIpBlocked(string $ip): bool
    {
        if ($ip === '' || in_array($ip, ['127.0.0.1', '::1'], true)) {
            return false;
        }

        return (bool) Cache::remember("sec:ip_blocked:{$ip}", 60, function () use ($ip): bool {
            try {
                return IpBlock::query()
                    ->where('ip_address', $ip)
                    ->where(function ($q) {
                        $q->where('is_permanent', true)
                            ->orWhere('blocked_until', '>', now());
                    })
                    ->exists();
            } catch (\Throwable) {
                return false;
            }
        });
    }

    public function recordViolation(string $ip, string $reason): void
    {
        if ($ip === '' || in_array($ip, ['127.0.0.1', '::1'], true)) {
            return;
        }

        $maxViolations = (int) config('security.ip_block_max_violations', 10);
        $blockMinutes = (int) config('security.ip_block_minutes', 30);

        $countKey = "sec:ip_violations:{$ip}";
        $attempts = (int) Cache::get($countKey, 0) + 1;
        Cache::put($countKey, $attempts, now()->addMinutes($blockMinutes));

        if ($attempts >= $maxViolations) {
            try {
                IpBlock::query()->updateOrCreate(
                    ['ip_address' => $ip],
                    [
                        'reason' => $reason,
                        'attempts' => $attempts,
                        'blocked_until' => now()->addMinutes($blockMinutes),
                        'is_permanent' => false,
                    ]
                );
                Cache::put("sec:ip_blocked:{$ip}", true, now()->addMinutes($blockMinutes));
            } catch (\Throwable) {
                // Bỏ qua nếu bảng chưa được migrate
            }
        }
    }

    public function unblockIp(string $ip): void
    {
        IpBlock::query()->where('ip_address', $ip)->delete();
        Cache::forget("sec:ip_blocked:{$ip}");
        Cache::forget("sec:ip_violations:{$ip}");
    }
}
