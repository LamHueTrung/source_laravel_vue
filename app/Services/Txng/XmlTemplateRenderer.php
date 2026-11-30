<?php

namespace App\Services\Txng;

use DOMDocument;

/**
 * Render XML từ Template cấu hình động, kiểm tra XSD và parse phản hồi Core an toàn (chống XXE).
 */
class XmlTemplateRenderer
{
    public function render(string $template, array $data): string
    {
        // Hỗ trợ vòng lặp {{#each key}}...{{/each}}
        $rendered = preg_replace_callback('/\{\{#each\s+([a-zA-Z0-9_]+)\}\}(.*?)\{\{\/each\}\}/s', function (array $m) use ($data): string {
            $items = $data[$m[1]] ?? [];
            if (! is_array($items)) {
                return '';
            }
            $out = '';
            foreach ($items as $item) {
                $block = $m[2];
                if (is_array($item)) {
                    $block = $this->replaceVars($block, $item);
                }
                $out .= $block;
            }

            return $out;
        }, $template) ?? $template;

        return $this->replaceVars($rendered, $data);
    }

    /**
     * @return array{valid: bool, errors: array<int, string>}
     */
    public function validateXsd(string $xml, ?string $xsdContent): array
    {
        if (empty(trim((string) $xsdContent))) {
            return ['valid' => true, 'errors' => []];
        }

        $prev = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $dom = new DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR);
        $valid = $loaded && $dom->schemaValidateSource($xsdContent);

        $errors = [];
        foreach (libxml_get_errors() as $err) {
            $errors[] = trim($err->message)." (dòng {$err->line})";
        }
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return ['valid' => $valid, 'errors' => $errors];
    }

    /**
     * Giải mã XML phản hồi từ CoreTXNG (thông điệp 001 / 203), chặn XXE.
     *
     * @return array{mlt_diep: ?string, result: ?string, core_code: ?string, reason: ?string}
     */
    public function parseCoreResponse(?string $xml): array
    {
        if (empty(trim((string) $xml))) {
            return ['mlt_diep' => null, 'result' => null, 'core_code' => null, 'reason' => null];
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $ok = @$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $ok) {
            return ['mlt_diep' => null, 'result' => null, 'core_code' => null, 'reason' => 'XML phản hồi không hợp lệ'];
        }

        $textOf = static function (DOMDocument $d, array $tags): ?string {
            foreach ($tags as $tag) {
                $nodes = $d->getElementsByTagName($tag);
                if ($nodes->length > 0) {
                    $val = trim((string) $nodes->item(0)?->textContent);
                    if ($val !== '') {
                        return $val;
                    }
                }
            }

            return null;
        };

        $mlt = $textOf($dom, ['MLTDiep', 'MaLoaiThongDiep', 'TypeCode']);
        $statusRaw = strtoupper((string) $textOf($dom, ['TrangThai', 'KetQua', 'Result', 'Status']));
        $result = match (true) {
            in_array($statusRaw, ['DUYET', 'APPROVED', 'THANH_CONG', '1', 'OK'], true) => 'DUYET',
            in_array($statusRaw, ['TU_CHOI', 'REJECTED', 'LOI', '0', 'ERROR'], true) => 'TU_CHOI',
            default => null,
        };

        return [
            'mlt_diep' => $mlt,
            'result' => $result,
            'core_code' => $textOf($dom, ['MaCore', 'CoreCode', 'MaDinhDanh']),
            'reason' => $textOf($dom, ['LyDo', 'MoTaLoi', 'GhiChu', 'Message']),
        ];
    }

    private function replaceVars(string $template, array $data): string
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', static function (array $m) use ($data): string {
            $val = $data[$m[1]] ?? '';
            if (is_array($val) || is_object($val)) {
                $val = (string) json_encode($val, JSON_UNESCAPED_UNICODE);
            }

            return htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        }, $template) ?? $template;
    }
}
