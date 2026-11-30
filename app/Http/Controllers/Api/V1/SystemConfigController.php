<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SystemConfig;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemConfigController extends Controller
{
    private const THEME_COLOR_KEYS = ['app_primary_color', 'app_bg_color'];

    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    private function isThemeColorConfigEnabled(): bool
    {
        return filter_var(env('ENABLE_THEME_COLOR_CONFIG'), FILTER_VALIDATE_BOOLEAN);
    }

    public function publicConfigs(): JsonResponse
    {
        $enabled = $this->isThemeColorConfigEnabled();
        $query = SystemConfig::query()
            ->select(['key', 'value', 'type'])
            ->where('is_public', true);

        if (! $enabled) {
            $query->whereNotIn('key', self::THEME_COLOR_KEYS);
        }

        $configs = $query->get()->pluck('value', 'key')->toArray();
        $configs['enable_theme_color_config'] = $enabled;

        return response()->json(['data' => $configs]);
    }

    public function index(): JsonResponse
    {
        $enabled = $this->isThemeColorConfigEnabled();
        $query = SystemConfig::query()
            ->select(['id', 'group', 'key', 'value', 'type', 'label', 'is_public', 'updated_at'])
            ->orderBy('group')
            ->orderBy('id');

        if (! $enabled) {
            $query->whereNotIn('key', self::THEME_COLOR_KEYS);
        }

        return response()->json([
            'data' => $query->get(),
            'meta' => ['enable_theme_color_config' => $enabled],
        ]);
    }

    public function bulkUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'configs' => ['required', 'array'],
            'configs.*.key' => ['required', 'string', 'exists:system_configs,key'],
            'configs.*.value' => ['nullable'],
        ]);

        $enabled = $this->isThemeColorConfigEnabled();
        $updatedKeys = [];

        foreach ($validated['configs'] as $item) {
            if (! $enabled && in_array($item['key'], self::THEME_COLOR_KEYS, true)) {
                continue;
            }

            SystemConfig::query()
                ->where('key', $item['key'])
                ->update([
                    'value' => is_bool($item['value']) ? ($item['value'] ? 'true' : 'false') : (string) $item['value'],
                    'updated_by' => $request->user()?->id,
                ]);
            $updatedKeys[] = $item['key'];
        }

        $this->auditLog->record($request, 'update', 'system', SystemConfig::class, null, null, ['keys' => $updatedKeys]);

        return response()->json(['message' => 'Cập nhật cấu hình hệ thống thành công.']);
    }
}
