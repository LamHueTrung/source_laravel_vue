<?php

namespace App\Services\Txng;

use App\Models\TxngConnection;
use App\Models\TxngDataSource;
use App\Models\TxngMappingProfile;
use App\Models\TxngMessageTemplate;
use App\Models\TxngSyncEntity;
use App\Models\TxngSyncMessage;
use Illuminate\Support\Facades\Cache;

class TxngSyncService
{
    public function __construct(
        private readonly DataSourceConnector $connector,
        private readonly MappingEngine $mappingEngine,
        private readonly XmlTemplateRenderer $xmlRenderer,
        private readonly MvanClient $mvanClient,
    ) {}

    /**
     * Chạy thử (Dry-run): đọc mẫu từ nguồn → mapping → kiểm tra lỗi → render XML → kiểm tra XSD.
     */
    public function dryRun(TxngMappingProfile $profile, int $limit = 5): array
    {
        $profile->loadMissing(['connection', 'dataSource', 'messageTemplate']);
        $rows = $this->connector->fetchRecords($profile->dataSource, $limit, 0);

        $results = [];
        foreach ($rows as $raw) {
            $mapped = $this->mappingEngine->transformRecord($raw, $profile, $profile->connection);
            $xml = $this->xmlRenderer->render($profile->messageTemplate->xml_template, $mapped['data']);
            $xsd = $this->xmlRenderer->validateXsd($xml, $profile->messageTemplate->xsd_content);

            $results[] = [
                'entity_key' => $mapped['entity_key'],
                'mapped_data' => $mapped['data'],
                'errors' => $mapped['errors'],
                'xsd_valid' => $xsd['valid'],
                'xsd_errors' => $xsd['errors'],
                'sendable' => $mapped['sendable'] && $xsd['valid'],
                'xml' => $xml,
            ];
        }

        return [
            'profile' => $profile->name,
            'type_code' => $profile->messageTemplate->type_code,
            'total_sampled' => count($results),
            'sendable_count' => count(array_filter($results, fn (array $r): bool => $r['sendable'])),
            'items' => $results,
        ];
    }

    /**
     * Đồng bộ 1 lô bản ghi của một Mapping Profile lên M-VAN.
     */
    public function syncProfile(TxngMappingProfile $profile, int $limit = 50, bool $force = false, ?string $actor = null): array
    {
        $profile->loadMissing(['connection', 'dataSource', 'messageTemplate']);

        if (Cache::get('txng:circuit_open')) {
            return ['ok' => false, 'message' => 'Hệ thống đang tạm ngắt mạch do lỗi xác thực 401/403 trước đó. Vui lòng kiểm tra kết nối M-VAN.'];
        }

        $rows = $this->connector->fetchRecords($profile->dataSource, $limit, 0);
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($rows as $raw) {
            $mapped = $this->mappingEngine->transformRecord($raw, $profile, $profile->connection);
            if (! $mapped['sendable']) {
                $failed++;
                continue;
            }

            $hash = hash('sha256', (string) json_encode($mapped['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $entity = TxngSyncEntity::query()
                ->where('mapping_profile_id', $profile->id)
                ->where('entity_key', $mapped['entity_key'])
                ->first();

            if (! $force && $entity && $entity->payload_hash === $hash && in_array($entity->sync_status, ['SENT', 'DUYET'], true)) {
                $skipped++;
                continue;
            }

            $hinhThuc = ($entity && $entity->last_message_id) ? 'THAY_THE' : 'MOI';
            $mapped['data']['_hinh_thuc'] = $hinhThuc;
            $xml = $this->xmlRenderer->render($profile->messageTemplate->xml_template, $mapped['data']);
            $xsd = $this->xmlRenderer->validateXsd($xml, $profile->messageTemplate->xsd_content);

            if (! $xsd['valid']) {
                $failed++;
                continue;
            }

            try {
                $resp = $this->mvanClient->sendRecord($profile->connection, $profile->messageTemplate->type_code, $xml);
                $parsed = $this->xmlRenderer->parseCoreResponse($resp['response_xml_from_core']);

                if (in_array($resp['http_status'], [401, 403], true)) {
                    Cache::put('txng:circuit_open', true, now()->addMinutes(30));
                }

                $isOk = $resp['status'] === 'success';
                $finalResult = $parsed['result'] ?? $resp['result'];
                $syncStatus = $isOk ? ($finalResult ?: 'SENT') : 'LOI';

                $msg = TxngSyncMessage::create([
                    'mapping_profile_id' => $profile->id,
                    'entity_key' => $mapped['entity_key'],
                    'direction' => 'OUT',
                    'type_code' => $profile->messageTemplate->type_code,
                    'hinh_thuc' => $hinhThuc,
                    'request_xml' => $xml,
                    'request_at' => now(),
                    'http_status' => $resp['http_status'],
                    'status' => $resp['status'],
                    'response_code' => $resp['code'],
                    'response_message' => $parsed['reason'] ?: $resp['message'],
                    'message_code_ref' => $resp['message_code_ref'],
                    'result' => $finalResult,
                    'response_xml_from_core' => $resp['response_xml_from_core'],
                    'next_poll_at' => ($isOk && ! $finalResult && $resp['message_code_ref']) ? now()->addMinutes(15) : null,
                    'created_by' => $actor,
                ]);

                TxngSyncEntity::updateOrCreate(
                    ['mapping_profile_id' => $profile->id, 'entity_key' => $mapped['entity_key']],
                    [
                        'payload_hash' => $hash,
                        'sync_status' => $syncStatus,
                        'core_code' => $parsed['core_code'] ?? $entity?->core_code,
                        'last_message_id' => $msg->id,
                        'last_synced_at' => now(),
                        'last_error' => $isOk ? null : ($parsed['reason'] ?: $resp['message']),
                    ]
                );

                $isOk ? $sent++ : $failed++;
            } catch (\Throwable $e) {
                $failed++;
                TxngSyncEntity::updateOrCreate(
                    ['mapping_profile_id' => $profile->id, 'entity_key' => $mapped['entity_key']],
                    [
                        'payload_hash' => $hash,
                        'sync_status' => 'LOI',
                        'last_synced_at' => now(),
                        'last_error' => $e->getMessage(),
                    ]
                );
            }
        }

        return [
            'ok' => true,
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
        ];
    }

    /**
     * Checklist tự kiểm tra mức độ sẵn sàng (hiển thị trên Dashboard & Hướng dẫn sử dụng).
     */
    public function readinessChecklist(): array
    {
        $conn = TxngConnection::query()->where('is_active', true)->first();
        $hasKeys = $conn ? is_file($this->mvanClient->resolveSafePath($conn->private_key_path)) : false;
        $hasKeyId = $conn && ! empty($conn->key_id);
        $hasSource = TxngDataSource::query()->where('is_active', true)->exists();
        $hasTemplate = TxngMessageTemplate::query()->where('is_active', true)->exists();
        $hasMapping = TxngMappingProfile::query()->where('is_active', true)->exists();

        return [
            ['key' => 'connection', 'title' => 'Tạo hồ sơ kết nối M-VAN & tham số VN-2000', 'done' => (bool) $conn, 'route' => '/connections'],
            ['key' => 'rsa_keys', 'title' => 'Sinh cặp khóa ký số RSA-2048 & tải khóa công khai', 'done' => $hasKeys, 'route' => '/connections'],
            ['key' => 'key_id', 'title' => 'Khai báo X-Key-Id & kiểm tra kết nối cổng M-VAN', 'done' => $hasKeyId, 'route' => '/connections'],
            ['key' => 'data_source', 'title' => 'Khai báo ít nhất 1 Nguồn dữ liệu (DB / API / Excel)', 'done' => $hasSource, 'route' => '/data-sources'],
            ['key' => 'template', 'title' => 'Khai báo Loại thông điệp & Mẫu XML (101 / 201 / 401...)', 'done' => $hasTemplate, 'route' => '/message-templates'],
            ['key' => 'mapping', 'title' => 'Tạo Hồ sơ Mapping & chạy thử (Dry-run) thành công', 'done' => $hasMapping, 'route' => '/mapping-studio'],
        ];
    }
}
