<?php

namespace App\Services\Txng;

use App\Models\TxngConnection;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MvanClient
{
    private const ENDPOINTS = [
        'send_record' => '/Api/traceHub/send_record',
        'receive_record' => '/Api/traceHub/receive_record',
        'check_message' => '/Api/traceHub/check_message',
    ];

    public function sendRecord(TxngConnection $connection, string $typeCode, string $xml, ?string $registrationCode = null): array
    {
        $body = [
            'record' => base64_encode($xml),
            'type_code' => $typeCode,
        ];
        if ($registrationCode !== null && $registrationCode !== '') {
            $body['registration_code'] = $registrationCode;
        }

        return $this->post($connection, 'send_record', $body);
    }

    public function checkMessage(TxngConnection $connection, string $messageCodeRef): array
    {
        return $this->post($connection, 'check_message', [
            'message_code_ref' => $messageCodeRef,
        ]);
    }

    public function receiveRecord(TxngConnection $connection, string $messageCode): array
    {
        return $this->post($connection, 'receive_record', [
            'message_code' => $messageCode,
        ]);
    }

    public function sign(TxngConnection $connection, int $timestamp, string $rawBody): string
    {
        $privateKeyPath = $this->resolveSafePath($connection->private_key_path);
        if (! is_file($privateKeyPath)) {
            throw new RuntimeException("Không tìm thấy private key: {$connection->private_key_path}");
        }

        $key = openssl_pkey_get_private((string) file_get_contents($privateKeyPath));
        if ($key === false) {
            throw new RuntimeException('Private key RSA không hợp lệ: '.openssl_error_string());
        }

        $signature = '';
        if (! openssl_sign($timestamp.$rawBody, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Không ký được request M-VAN: '.openssl_error_string());
        }

        return base64_encode($signature);
    }

    public function verify(TxngConnection $connection, int $timestamp, string $rawBody, string $signatureBase64): bool
    {
        $publicKeyPath = $this->resolveSafePath($connection->public_key_path);
        if (! is_file($publicKeyPath)) {
            throw new RuntimeException("Không tìm thấy public key: {$connection->public_key_path}");
        }

        $publicKey = openssl_pkey_get_public((string) file_get_contents($publicKeyPath));
        if ($publicKey === false) {
            throw new RuntimeException('Public key RSA không hợp lệ.');
        }

        return openssl_verify($timestamp.$rawBody, base64_decode($signatureBase64, true) ?: '', $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * Sinh cặp khóa RSA 2048-bit an toàn ngoài thư mục public/.
     *
     * @return array{private_key_path: string, public_key_path: string, public_key_pem: string}
     */
    public function generateKeyPair(TxngConnection $connection, bool $force = false): array
    {
        $privPath = $this->resolveSafePath($connection->private_key_path);
        $pubPath = $this->resolveSafePath($connection->public_key_path);

        if (! $force && is_file($privPath)) {
            throw new RuntimeException('Khóa ký số đã tồn tại. Chọn "Tạo lại khóa" nếu muốn ghi đè (khóa cũ sẽ mất hiệu lực).');
        }

        $dir = dirname($privPath);
        if (! is_dir($dir) && ! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException("Không tạo được thư mục khóa: {$dir}");
        }

        $opensslConfig = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $cnfPath = getenv('OPENSSL_CONF') ?: dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
        if (is_file($cnfPath)) {
            $opensslConfig['config'] = $cnfPath;
        }

        $res = openssl_pkey_new($opensslConfig);
        if ($res === false) {
            throw new RuntimeException('Không sinh được cặp khóa RSA: '.openssl_error_string());
        }

        $privatePem = '';
        if (! openssl_pkey_export($res, $privatePem, null, $opensslConfig)) {
            throw new RuntimeException('Không xuất được khóa riêng RSA: '.openssl_error_string());
        }
        $details = openssl_pkey_get_details($res);
        $publicPem = $details['key'] ?? '';

        file_put_contents($privPath, $privatePem);
        @chmod($privPath, 0600);
        file_put_contents($pubPath, $publicPem);
        @chmod($pubPath, 0644);

        return [
            'private_key_path' => $connection->private_key_path,
            'public_key_path' => $connection->public_key_path,
            'public_key_pem' => $publicPem,
        ];
    }

    public function getPublicKeyPem(TxngConnection $connection): ?string
    {
        $pubPath = $this->resolveSafePath($connection->public_key_path);

        return is_file($pubPath) ? (string) file_get_contents($pubPath) : null;
    }

    public function ping(TxngConnection $connection): array
    {
        $steps = [];

        // Bước 1: Kiểm tra tồn tại cặp khóa
        $privExists = is_file($this->resolveSafePath($connection->private_key_path));
        $pubExists = is_file($this->resolveSafePath($connection->public_key_path));
        $steps[] = [
            'step' => 'key_files',
            'label' => 'Kiểm tra cặp khóa RSA-2048',
            'ok' => $privExists && $pubExists,
            'message' => ($privExists && $pubExists) ? 'Đã tìm thấy khóa riêng & khóa công khai.' : 'Chưa sinh cặp khóa ký số RSA.',
        ];

        // Bước 2: Tự kiểm tra ký & xác thực nội bộ
        $signOk = false;
        $signMsg = 'Bỏ qua do chưa có khóa.';
        if ($privExists && $pubExists) {
            try {
                $ts = time();
                $sample = '{"ping":true}';
                $sig = $this->sign($connection, $ts, $sample);
                $signOk = $this->verify($connection, $ts, $sample, $sig);
                $signMsg = $signOk ? 'Chữ ký RSA-SHA256 khớp hoàn toàn với khóa công khai.' : 'Chữ ký không khớp khóa công khai.';
            } catch (\Throwable $e) {
                $signMsg = $e->getMessage();
            }
        }
        $steps[] = [
            'step' => 'local_sign',
            'label' => 'Kiểm chứng thuật toán ký RSA-SHA256',
            'ok' => $signOk,
            'message' => $signMsg,
        ];

        // Bước 3: Gọi cổng M-VAN thật nếu đã có Key ID
        $remoteOk = false;
        $remoteMsg = 'Chưa khai báo X-Key-Id do M-VAN cấp.';
        if ($signOk && ! empty($connection->key_id)) {
            try {
                $res = $this->checkMessage($connection, 'PING-'.time());
                $remoteOk = $res['http_status'] > 0 && $res['http_status'] !== 401 && $res['http_status'] !== 403;
                $remoteMsg = sprintf('HTTP %d — %s', $res['http_status'], $res['message'] ?: ($res['code'] ?: 'Đã phản hồi từ M-VAN'));
            } catch (\Throwable $e) {
                $remoteMsg = $e->getMessage();
            }
        }
        $steps[] = [
            'step' => 'mvan_gateway',
            'label' => 'Xác thực với cổng M-VAN ('.$connection->base_url.')',
            'ok' => $remoteOk,
            'message' => $remoteMsg,
        ];

        $allOk = $privExists && $pubExists && $signOk && $remoteOk;
        $connection->update([
            'last_ping_at' => now(),
            'last_ping_status' => $allOk ? 'connected' : 'failed',
        ]);

        return ['ok' => $allOk, 'steps' => $steps];
    }

    private function post(TxngConnection $connection, string $endpoint, array $body): array
    {
        if (empty($connection->key_id)) {
            throw new RuntimeException('Chưa cấu hình X-Key-Id cho kết nối M-VAN.');
        }

        $url = rtrim($connection->base_url, '/').self::ENDPOINTS[$endpoint];
        $rawBody = (string) json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timestamp = time();

        $headers = [
            'Content-Type: application/json; charset=utf-8',
            'Accept: application/json',
            'X-Key-Id: '.$connection->key_id,
            'X-TCGP-Timestamp: '.$timestamp,
            'X-TCGP-Signature: '.$this->sign($connection, $timestamp, $rawBody),
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $rawBody,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
        ]);

        $responseBody = curl_exec($ch);
        $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false) {
            Log::warning("MVAN {$endpoint} transport error: {$curlError}");
            throw new RuntimeException('Lỗi kết nối M-VAN: '.$curlError);
        }

        $json = json_decode((string) $responseBody, true) ?: [];

        Log::info("MVAN {$endpoint}", [
            'http_status' => $httpStatus,
            'status' => $json['status'] ?? null,
            'code' => $json['code'] ?? null,
        ]);

        return [
            'http_status' => $httpStatus,
            'status' => $json['status'] ?? ($httpStatus >= 200 && $httpStatus < 300 ? 'success' : 'error'),
            'code' => $json['code'] ?? null,
            'message' => $json['message'] ?? null,
            'message_code_ref' => $json['message_code_ref'] ?? null,
            'result' => $json['result'] ?? null,
            'response_xml_from_core' => ! empty($json['response_xml_from_core'])
                ? (base64_decode((string) $json['response_xml_from_core'], true) ?: null)
                : null,
            'raw' => (string) $responseBody,
        ];
    }

    public function resolveSafePath(string $path): string
    {
        $full = preg_match('#^([a-zA-Z]:[\\\\/]|/)#', $path) ? $path : base_path($path);
        $publicDir = rtrim(str_replace('\\', '/', strtolower(realpath(public_path()) ?: public_path())), '/').'/';
        $dir = realpath(dirname($full));
        $normalized = str_replace('\\', '/', strtolower($dir !== false ? $dir.'/'.basename($full) : $full));

        if (str_starts_with($normalized, $publicDir)) {
            throw new RuntimeException('Không được phép lưu khóa ký số bên trong thư mục public/.');
        }

        return $full;
    }
}
