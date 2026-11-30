<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TxngConnection;
use App\Models\TxngDataSource;
use App\Models\TxngDictionary;
use App\Models\TxngMappingProfile;
use App\Models\TxngMessageTemplate;
use App\Models\TxngSyncEntity;
use App\Models\TxngSyncMessage;
use App\Services\Txng\DataSourceConnector;
use App\Services\Txng\MvanClient;
use App\Services\Txng\TxngSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class TxngSyncHubController extends Controller
{
    public function __construct(
        private readonly TxngSyncService $syncService,
        private readonly DataSourceConnector $connector,
        private readonly MvanClient $mvanClient,
    ) {}

    public function overview(): JsonResponse
    {
        $activeConn = TxngConnection::query()->where('is_active', true)->first();
        $statusCounts = TxngSyncEntity::query()
            ->select('sync_status', DB::raw('COUNT(*) as total'))
            ->groupBy('sync_status')
            ->pluck('total', 'sync_status')
            ->toArray();

        $dailyTrend = TxngSyncMessage::query()
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('day')
            ->get();

        return response()->json([
            'connection' => $activeConn,
            'circuit_open' => (bool) Cache::get('txng:circuit_open', false),
            'kpi' => [
                'profiles' => TxngMappingProfile::query()->where('is_active', true)->count(),
                'data_sources' => TxngDataSource::query()->where('is_active', true)->count(),
                'templates' => TxngMessageTemplate::query()->where('is_active', true)->count(),
                'entities_total' => array_sum($statusCounts),
                'approved' => (int) ($statusCounts['DUYET'] ?? 0),
                'pending' => (int) (($statusCounts['SENT'] ?? 0) + ($statusCounts['PENDING'] ?? 0)),
                'errors' => (int) (($statusCounts['LOI'] ?? 0) + ($statusCounts['TU_CHOI'] ?? 0)),
            ],
            'status_counts' => $statusCounts,
            'daily_trend' => $dailyTrend,
            'readiness' => $this->syncService->readinessChecklist(),
        ]);
    }

    /* ==================== CONNECTIONS ==================== */

    public function listConnections(): JsonResponse
    {
        $items = TxngConnection::query()->orderByDesc('is_active')->orderByDesc('id')->get()
            ->map(function (TxngConnection $c): array {
                $arr = $c->toArray();
                $arr['has_public_key'] = $this->mvanClient->getPublicKeyPem($c) !== null;
                $arr['public_key_pem'] = $this->mvanClient->getPublicKeyPem($c);

                return $arr;
            });

        return response()->json(['data' => $items]);
    }

    public function storeConnection(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'province_code' => 'required|string|max:20',
            'province_name' => 'required|string|max:120',
            'environment' => 'required|in:uat,prod',
            'base_url' => 'required|url|max:255',
            'key_id' => 'nullable|string|max:150',
            'sender_tax_code' => 'nullable|string|max:50',
            'sender_name' => 'nullable|string|max:255',
            'callback_username' => 'nullable|string|max:100',
            'callback_password' => 'nullable|string|max:150',
            'vn2000_meridian' => 'required|numeric|between:100,115',
            'province_bounds' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        if (! empty($data['callback_password'])) {
            $data['callback_password_encrypted'] = Crypt::encryptString($data['callback_password']);
        }
        unset($data['callback_password']);

        $conn = TxngConnection::create($data);

        return response()->json(['data' => $conn, 'message' => 'Đã tạo hồ sơ kết nối M-VAN.'], 201);
    }

    public function updateConnection(Request $request, TxngConnection $connection): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'province_code' => 'required|string|max:20',
            'province_name' => 'required|string|max:120',
            'environment' => 'required|in:uat,prod',
            'base_url' => 'required|url|max:255',
            'key_id' => 'nullable|string|max:150',
            'sender_tax_code' => 'nullable|string|max:50',
            'sender_name' => 'nullable|string|max:255',
            'callback_username' => 'nullable|string|max:100',
            'callback_password' => 'nullable|string|max:150',
            'vn2000_meridian' => 'required|numeric|between:100,115',
            'province_bounds' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        if (! empty($data['callback_password'])) {
            $data['callback_password_encrypted'] = Crypt::encryptString($data['callback_password']);
        }
        unset($data['callback_password']);

        $connection->update($data);

        return response()->json(['data' => $connection, 'message' => 'Đã cập nhật cấu hình kết nối M-VAN.']);
    }

    public function generateKey(Request $request, TxngConnection $connection): JsonResponse
    {
        try {
            $result = $this->mvanClient->generateKeyPair($connection, (bool) $request->boolean('force'));

            return response()->json(['data' => $result, 'message' => 'Đã sinh cặp khóa RSA-2048 thành công.']);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function pingConnection(TxngConnection $connection): JsonResponse
    {
        $result = $this->mvanClient->ping($connection);
        if ($result['ok']) {
            Cache::forget('txng:circuit_open');
        }

        return response()->json($result);
    }

    /* ==================== DATA SOURCES ==================== */

    public function listDataSources(): JsonResponse
    {
        $items = TxngDataSource::query()->orderByDesc('id')->get();

        return response()->json(['data' => $items]);
    }

    public function storeDataSource(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'driver' => 'required|in:database,api,excel',
            'config' => 'nullable|array',
            'query_or_endpoint' => 'nullable|string',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $source = TxngDataSource::create([
            'name' => $data['name'],
            'driver' => $data['driver'],
            'config_encrypted' => ! empty($data['config']) ? $this->connector->encryptConfig($data['config']) : null,
            'query_or_endpoint' => $data['query_or_endpoint'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json(['data' => $source, 'message' => 'Đã tạo nguồn dữ liệu.'], 201);
    }

    public function updateDataSource(Request $request, TxngDataSource $dataSource): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'driver' => 'required|in:database,api,excel',
            'config' => 'nullable|array',
            'query_or_endpoint' => 'nullable|string',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $update = [
            'name' => $data['name'],
            'driver' => $data['driver'],
            'query_or_endpoint' => $data['query_or_endpoint'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];
        if (! empty($data['config'])) {
            $update['config_encrypted'] = $this->connector->encryptConfig($data['config']);
        }

        $dataSource->update($update);

        return response()->json(['data' => $dataSource, 'message' => 'Đã cập nhật nguồn dữ liệu.']);
    }

    public function deleteDataSource(TxngDataSource $dataSource): JsonResponse
    {
        $dataSource->delete();

        return response()->json(['message' => 'Đã xóa nguồn dữ liệu.']);
    }

    public function testDataSource(TxngDataSource $dataSource): JsonResponse
    {
        return response()->json($this->connector->testAndInspect($dataSource));
    }

    /* ==================== MESSAGE TEMPLATES ==================== */

    public function listTemplates(): JsonResponse
    {
        return response()->json([
            'data' => TxngMessageTemplate::query()->orderBy('type_code')->get(),
        ]);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type_code' => 'required|string|max:20',
            'name' => 'required|string|max:180',
            'domain_group' => 'required|string|max:50',
            'depends_on_type_code' => 'nullable|string|max:20',
            'xml_template' => 'required|string',
            'xsd_content' => 'nullable|string',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $tpl = TxngMessageTemplate::create($data);

        return response()->json(['data' => $tpl, 'message' => 'Đã tạo mẫu thông điệp XML.'], 201);
    }

    public function updateTemplate(Request $request, TxngMessageTemplate $template): JsonResponse
    {
        $data = $request->validate([
            'type_code' => 'required|string|max:20',
            'name' => 'required|string|max:180',
            'domain_group' => 'required|string|max:50',
            'depends_on_type_code' => 'nullable|string|max:20',
            'xml_template' => 'required|string',
            'xsd_content' => 'nullable|string',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $template->update($data);

        return response()->json(['data' => $template, 'message' => 'Đã cập nhật mẫu thông điệp XML.']);
    }

    public function deleteTemplate(TxngMessageTemplate $template): JsonResponse
    {
        $template->delete();

        return response()->json(['message' => 'Đã xóa mẫu thông điệp.']);
    }

    /* ==================== MAPPING PROFILES & DRY-RUN / SYNC ==================== */

    public function listMappings(): JsonResponse
    {
        $items = TxngMappingProfile::query()
            ->with(['connection:id,name,province_name,vn2000_meridian', 'dataSource:id,name,driver,sample_schema', 'messageTemplate:id,type_code,name'])
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function storeMapping(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'connection_id' => 'required|exists:txng_connections,id',
            'data_source_id' => 'required|exists:txng_data_sources,id',
            'message_template_id' => 'required|exists:txng_message_templates,id',
            'key_field' => 'required|string|max:100',
            'filter_rules' => 'nullable|array',
            'field_mappings' => 'required|array',
            'is_active' => 'boolean',
        ]);

        $profile = TxngMappingProfile::create($data);

        return response()->json(['data' => $profile, 'message' => 'Đã lưu hồ sơ Mapping.'], 201);
    }

    public function updateMapping(Request $request, TxngMappingProfile $mappingProfile): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'connection_id' => 'required|exists:txng_connections,id',
            'data_source_id' => 'required|exists:txng_data_sources,id',
            'message_template_id' => 'required|exists:txng_message_templates,id',
            'key_field' => 'required|string|max:100',
            'filter_rules' => 'nullable|array',
            'field_mappings' => 'required|array',
            'is_active' => 'boolean',
        ]);

        $mappingProfile->update($data);

        return response()->json(['data' => $mappingProfile, 'message' => 'Đã cập nhật hồ sơ Mapping.']);
    }

    public function dryRun(Request $request, TxngMappingProfile $mappingProfile): JsonResponse
    {
        try {
            $limit = min(max((int) $request->input('limit', 5), 1), 20);

            return response()->json($this->syncService->dryRun($mappingProfile, $limit));
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function triggerSync(Request $request, TxngMappingProfile $mappingProfile): JsonResponse
    {
        $limit = min(max((int) $request->input('limit', 50), 1), 200);
        $force = (bool) $request->boolean('force');
        $actor = $request->user()?->username ?? 'system';

        return response()->json($this->syncService->syncProfile($mappingProfile, $limit, $force, $actor));
    }

    /* ==================== DICTIONARIES ==================== */

    public function listDictionaries(Request $request): JsonResponse
    {
        $query = TxngDictionary::query()
            ->select(['id', 'category', 'source_value', 'target_code', 'target_name', 'status', 'updated_at']);

        if ($cat = $request->input('category')) {
            $query->where('category', $cat);
        }
        if ($q = $request->input('search')) {
            $query->where(function ($sub) use ($q): void {
                $sub->where('source_value', 'like', "%{$q}%")
                    ->orWhere('target_name', 'like', "%{$q}%")
                    ->orWhere('target_code', 'like', "%{$q}%");
            });
        }

        return response()->json(['data' => $query->orderBy('category')->orderBy('source_value')->limit(300)->get()]);
    }

    public function storeDictionary(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => 'required|string|max:60',
            'source_value' => 'required|string|max:255',
            'target_code' => 'nullable|string|max:100',
            'target_name' => 'required|string|max:255',
            'status' => 'in:auto,approved,ignored',
        ]);

        $item = TxngDictionary::updateOrCreate(
            ['category' => $data['category'], 'source_value' => $data['source_value']],
            ['target_code' => $data['target_code'] ?? null, 'target_name' => $data['target_name'], 'status' => $data['status'] ?? 'approved']
        );

        return response()->json(['data' => $item, 'message' => 'Đã lưu mục từ điển.'], 201);
    }

    public function deleteDictionary(TxngDictionary $dictionary): JsonResponse
    {
        $dictionary->delete();

        return response()->json(['message' => 'Đã xóa mục từ điển.']);
    }

    /* ==================== MONITOR & CALLBACK ==================== */

    public function listMessages(Request $request): JsonResponse
    {
        $query = TxngSyncMessage::query()
            ->with('mappingProfile:id,name')
            ->orderByDesc('id');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($typeCode = $request->input('type_code')) {
            $query->where('type_code', $typeCode);
        }

        return response()->json([
            'data' => $query->limit(200)->get(),
        ]);
    }

    public function resetCircuit(): JsonResponse
    {
        Cache::forget('txng:circuit_open');

        return response()->json(['message' => 'Đã mở lại mạch đồng bộ M-VAN.']);
    }

    public function callback(Request $request): JsonResponse
    {
        $conn = TxngConnection::query()->where('is_active', true)->first();
        if (! $conn || empty($conn->callback_username) || empty($conn->callback_password_encrypted)) {
            return response()->json(['message' => 'Callback chưa được cấu hình.'], 401);
        }

        $expectedPass = Crypt::decryptString($conn->callback_password_encrypted);
        $userOk = hash_equals($conn->callback_username, (string) $request->getUser());
        $passOk = hash_equals($expectedPass, (string) $request->getPassword());

        if (! $userOk || ! $passOk) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        TxngSyncMessage::create([
            'direction' => 'IN',
            'type_code' => (string) $request->input('type_code', 'CALLBACK'),
            'message_code_ref' => $request->input('message_code'),
            'status' => 'received',
            'response_xml_from_core' => $request->input('xml_data') ? (base64_decode((string) $request->input('xml_data'), true) ?: null) : null,
            'request_at' => now(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Callback received']);
    }
}
