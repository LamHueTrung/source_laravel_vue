<?php

namespace App\Services\Txng;

use App\Models\TxngDataSource;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use PDO;
use RuntimeException;

/**
 * Kết nối nguồn dữ liệu đa dạng (Database ngoài / REST API / File CSV-JSON mẫu)
 * theo cấu hình động lưu trong txng_data_sources.
 */
class DataSourceConnector
{
    public function decodeConfig(TxngDataSource $source): array
    {
        if (empty($source->config_encrypted)) {
            return [];
        }

        try {
            $json = Crypt::decryptString($source->config_encrypted);

            return json_decode($json, true) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function encryptConfig(array $config): string
    {
        return Crypt::encryptString((string) json_encode($config, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Kiểm tra kết nối và dò danh sách cột + 5 bản ghi mẫu.
     *
     * @return array{ok: bool, message: string, columns: array<int, string>, sample: array<int, array<string, mixed>>}
     */
    public function testAndInspect(TxngDataSource $source): array
    {
        try {
            $records = $this->fetchRecords($source, 5, 0);
            $columns = ! empty($records) ? array_keys($records[0]) : [];
            $source->update(['sample_schema' => $columns]);

            return [
                'ok' => true,
                'message' => sprintf('Kết nối thành công! Đã dò thấy %d cột và %d dòng mẫu.', count($columns), count($records)),
                'columns' => $columns,
                'sample' => $records,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'columns' => [],
                'sample' => [],
            ];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchRecords(TxngDataSource $source, int $limit = 50, int $offset = 0): array
    {
        $config = $this->decodeConfig($source);

        return match ($source->driver) {
            'database' => $this->fetchFromDatabase($config, (string) $source->query_or_endpoint, $limit, $offset),
            'api' => $this->fetchFromApi($config, (string) $source->query_or_endpoint, $limit, $offset),
            'excel' => $this->fetchFromFile($config, (string) $source->query_or_endpoint, $limit, $offset),
            default => throw new RuntimeException("Driver nguồn dữ liệu không được hỗ trợ: {$source->driver}"),
        };
    }

    private function fetchFromDatabase(array $cfg, string $queryOrTable, int $limit, int $offset): array
    {
        $dbType = $cfg['db_type'] ?? 'mysql';
        $host = $cfg['host'] ?? '127.0.0.1';
        $port = $cfg['port'] ?? ($dbType === 'pgsql' ? 5432 : 3306);
        $database = $cfg['database'] ?? '';
        $username = $cfg['username'] ?? '';
        $password = $cfg['password'] ?? '';

        $dsn = match ($dbType) {
            'pgsql' => "pgsql:host={$host};port={$port};dbname={$database}",
            'sqlsrv' => "sqlsrv:Server={$host},{$port};Database={$database}",
            default => "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        };

        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 15,
        ]);

        $trimmed = trim($queryOrTable);
        // Chỉ cho phép truy vấn SELECT hoặc tên bảng an toàn (chặn ghi/xóa dữ liệu nguồn)
        if (preg_match('/^\s*SELECT\b/i', $trimmed)) {
            if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|EXEC)\b/i', $trimmed)) {
                throw new RuntimeException('Câu truy vấn nguồn chỉ được phép dùng SELECT (chỉ đọc).');
            }
            $sql = "SELECT * FROM ({$trimmed}) AS txng_src LIMIT {$limit} OFFSET {$offset}";
        } else {
            if (! preg_match('/^[a-zA-Z0-9_.]+$/', $trimmed)) {
                throw new RuntimeException('Tên bảng nguồn không hợp lệ.');
            }
            $sql = "SELECT * FROM {$trimmed} LIMIT {$limit} OFFSET {$offset}";
        }

        return $pdo->query($sql)->fetchAll() ?: [];
    }

    private function fetchFromApi(array $cfg, string $endpoint, int $limit, int $offset): array
    {
        if (empty($endpoint)) {
            throw new RuntimeException('Chưa khai báo URL REST API nguồn.');
        }

        $request = Http::timeout(20)->acceptJson();
        if (! empty($cfg['bearer_token'])) {
            $request = $request->withToken($cfg['bearer_token']);
        } elseif (! empty($cfg['api_key_header']) && ! empty($cfg['api_key_value'])) {
            $request = $request->withHeaders([$cfg['api_key_header'] => $cfg['api_key_value']]);
        }

        $response = $request->get($endpoint, ['limit' => $limit, 'offset' => $offset]);
        if (! $response->successful()) {
            throw new RuntimeException("API nguồn trả về lỗi HTTP {$response->status()}.");
        }

        $payload = $response->json();
        $dataPath = $cfg['data_path'] ?? 'data';
        $items = $dataPath ? data_get($payload, $dataPath, $payload) : $payload;

        if (! is_array($items)) {
            return [];
        }

        return array_slice(array_values($items), 0, $limit);
    }

    private function fetchFromFile(array $cfg, string $filePath, int $limit, int $offset): array
    {
        // Hỗ trợ cả dữ liệu JSON mẫu lưu trực tiếp trong config (để test nhanh) lẫn file CSV/JSON trên storage
        if (! empty($cfg['inline_rows']) && is_array($cfg['inline_rows'])) {
            return array_slice($cfg['inline_rows'], $offset, $limit);
        }

        $fullPath = str_starts_with($filePath, '/') || preg_match('#^[a-zA-Z]:[\\\\/]#', $filePath)
            ? $filePath
            : storage_path('app/private/'.$filePath);

        if (! is_file($fullPath)) {
            throw new RuntimeException("Không tìm thấy file dữ liệu nguồn: {$filePath}");
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        if ($ext === 'json') {
            $rows = json_decode((string) file_get_contents($fullPath), true) ?: [];

            return array_slice(array_values($rows), $offset, $limit);
        }

        // Mặc định đọc CSV (UTF-8 BOM safe)
        $handle = fopen($fullPath, 'r');
        if (! $handle) {
            throw new RuntimeException("Không mở được file CSV: {$filePath}");
        }

        $headers = fgetcsv($handle);
        if (! is_array($headers)) {
            fclose($handle);

            return [];
        }
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);

        $rows = [];
        $idx = 0;
        while (($line = fgetcsv($handle)) !== false) {
            if ($idx >= $offset && count($rows) < $limit) {
                $row = [];
                foreach ($headers as $i => $col) {
                    $row[trim((string) $col)] = $line[$i] ?? null;
                }
                $rows[] = $row;
            }
            $idx++;
            if (count($rows) >= $limit) {
                break;
            }
        }
        fclose($handle);

        return $rows;
    }
}
