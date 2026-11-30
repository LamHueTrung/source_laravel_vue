<?php

namespace App\Services\Txng;

use App\Models\TxngConnection;
use App\Models\TxngDictionary;
use App\Models\TxngMappingProfile;

/**
 * Động cơ ánh xạ & chuẩn hóa dữ liệu động theo cấu hình field_mappings.
 */
class MappingEngine
{
    /** @var array<string, array<string, array{code: ?string, name: string}>> */
    private array $dictCache = [];

    /**
     * @return array{entity_key: string, data: array<string, mixed>, errors: array<int, array{field: string, message: string}>, sendable: bool}
     */
    public function transformRecord(array $rawRecord, TxngMappingProfile $profile, ?TxngConnection $connection = null): array
    {
        $entityKey = (string) ($rawRecord[$profile->key_field] ?? '');
        $mappings = $profile->field_mappings ?? [];
        $meridian = $connection?->vn2000_meridian ?? 105.0;

        $output = [];
        $errors = [];

        foreach ($mappings as $rule) {
            $sourceField = $rule['source'] ?? '';
            $targetField = $rule['target'] ?? '';
            if ($targetField === '') {
                continue;
            }

            $value = $sourceField !== '' ? data_get($rawRecord, $sourceField) : null;
            if (($value === null || $value === '') && isset($rule['default']) && $rule['default'] !== '') {
                $value = $rule['default'];
            }

            $transform = $rule['transform'] ?? 'none';
            $arg = $rule['transform_arg'] ?? null;

            $value = $this->applyTransform($value, $transform, $arg, $rawRecord, $meridian);

            if (! empty($rule['required']) && ($value === null || $value === '')) {
                $errors[] = [
                    'field' => $targetField,
                    'message' => "Thiếu trường bắt buộc '{$targetField}' (nguồn: {$sourceField}).",
                ];
            }

            $output[$targetField] = $value;
        }

        // Bổ sung metadata đơn vị kết nối để XML Template dùng trực tiếp
        if ($connection) {
            $output['_sender_tax_code'] = $connection->sender_tax_code;
            $output['_sender_name'] = $connection->sender_name;
            $output['_province_code'] = $connection->province_code;
            $output['_province_name'] = $connection->province_name;
        }

        return [
            'entity_key' => $entityKey,
            'data' => $output,
            'errors' => $errors,
            'sendable' => count($errors) === 0 && $entityKey !== '',
        ];
    }

    private function applyTransform(mixed $value, string $transform, mixed $arg, array $rawRecord, float $meridian): mixed
    {
        if ($transform === 'none' || $transform === '') {
            return is_string($value) ? trim($value) : $value;
        }

        return match ($transform) {
            'trim' => is_string($value) ? trim($value) : $value,
            'normalize_phone' => $this->normalizePhone($value),
            'normalize_cccd' => $this->normalizeCccd($value),
            'date_ymd' => $this->normalizeDate($value, 'Y-m-d'),
            'date_dmy' => $this->normalizeDate($value, 'd/m/Y'),
            'multiply' => is_numeric($value) ? round((float) $value * (float) ($arg ?: 1), 2) : $value,
            'dictionary_lookup' => $this->lookupDictionary((string) $arg, (string) $value),
            'wgs84_to_vn2000_x' => $this->convertCoordinate($value, $rawRecord, $meridian, 'x'),
            'wgs84_to_vn2000_y' => $this->convertCoordinate($value, $rawRecord, $meridian, 'y'),
            'uppercase' => is_string($value) ? mb_strtoupper(trim($value)) : $value,
            default => $value,
        };
    }

    private function normalizePhone(mixed $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '84') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    private function normalizeCccd(mixed $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }

    private function normalizeDate(mixed $value, string $format): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $ts = strtotime(str_replace('/', '-', trim((string) $value)));

        return $ts !== false ? date($format, $ts) : (string) $value;
    }

    private function lookupDictionary(string $category, string $sourceValue): string
    {
        $key = mb_strtolower(trim($sourceValue));
        if ($key === '') {
            return '';
        }

        if (! isset($this->dictCache[$category])) {
            $rows = TxngDictionary::query()
                ->select(['source_value', 'target_code', 'target_name'])
                ->where('category', $category)
                ->whereIn('status', ['approved', 'auto'])
                ->get();

            $this->dictCache[$category] = [];
            foreach ($rows as $row) {
                $this->dictCache[$category][mb_strtolower(trim($row->source_value))] = [
                    'code' => $row->target_code,
                    'name' => $row->target_name,
                ];
            }
        }

        $hit = $this->dictCache[$category][$key] ?? null;

        return $hit ? ($hit['code'] ?: $hit['name']) : trim($sourceValue);
    }

    private function convertCoordinate(mixed $value, array $rawRecord, float $meridian, string $axis): ?float
    {
        // Hỗ trợ chuỗi "lat,lng" hoặc cặp cột lat/lng trong bản ghi
        $lat = null;
        $lng = null;
        if (is_string($value) && str_contains($value, ',')) {
            [$a, $b] = array_map('trim', explode(',', $value, 2));
            if (is_numeric($a) && is_numeric($b)) {
                $lat = (float) $a;
                $lng = (float) $b;
            }
        } elseif (isset($rawRecord['lat'], $rawRecord['lng']) && is_numeric($rawRecord['lat']) && is_numeric($rawRecord['lng'])) {
            $lat = (float) $rawRecord['lat'];
            $lng = (float) $rawRecord['lng'];
        }

        if ($lat === null || $lng === null) {
            return null;
        }

        $vn = Vn2000Converter::fromWgs84($lat, $lng, $meridian);

        return $vn[$axis];
    }
}
