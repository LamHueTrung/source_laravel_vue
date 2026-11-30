<?php

namespace Tests\Unit;

use App\Models\TxngConnection;
use App\Models\TxngMappingProfile;
use App\Services\Txng\MappingEngine;
use App\Services\Txng\MvanClient;
use App\Services\Txng\Vn2000Converter;
use App\Services\Txng\XmlTemplateRenderer;
use RuntimeException;
use Tests\TestCase;

class TxngSyncHubTest extends TestCase
{
    public function test_vn2000_converter_for_dong_thap_meridian(): void
    {
        // TP. Cao Lãnh, Đồng Tháp (~10.4552, 105.6328), kinh tuyến trục 105.0
        $res = Vn2000Converter::fromWgs84(10.4552, 105.6328, 105.0);

        $this->assertEquals(105.0, $res['meridian']);
        $this->assertGreaterThan(1100000, $res['x']);
        $this->assertLessThan(1200000, $res['x']);
        $this->assertGreaterThan(550000, $res['y']);
        $this->assertLessThan(600000, $res['y']);
    }

    public function test_mapping_engine_transforms_and_validates(): void
    {
        $engine = new MappingEngine();
        $conn = new TxngConnection([
            'sender_tax_code' => '1400000000',
            'sender_name' => 'Sở NN&MT Đồng Tháp',
            'vn2000_meridian' => 105.0,
        ]);
        $profile = new TxngMappingProfile([
            'key_field' => 'ma_ho',
            'field_mappings' => [
                ['source' => 'ten', 'target' => 'ten_nsx', 'transform' => 'trim', 'required' => true],
                ['source' => 'sdt', 'target' => 'phone', 'transform' => 'normalize_phone', 'required' => true],
                ['source' => 'cccd', 'target' => 'cccd', 'transform' => 'normalize_cccd', 'required' => true],
                ['source' => 'ngay', 'target' => 'ngay_thu', 'transform' => 'date_ymd', 'required' => false],
                ['source' => 'toa_do', 'target' => 'vn_x', 'transform' => 'wgs84_to_vn2000_x', 'required' => false],
            ],
        ]);

        $out = $engine->transformRecord([
            'ma_ho' => 'DT-01',
            'ten' => '  Nguyễn Văn A  ',
            'sdt' => '+84 912 345 678',
            'cccd' => '0870-8500-1234',
            'ngay' => '15/05/2026',
            'toa_do' => '10.4552,105.6328',
        ], $profile, $conn);

        $this->assertTrue($out['sendable']);
        $this->assertSame('DT-01', $out['entity_key']);
        $this->assertSame('Nguyễn Văn A', $out['data']['ten_nsx']);
        $this->assertSame('0912345678', $out['data']['phone']);
        $this->assertSame('087085001234', $out['data']['cccd']);
        $this->assertSame('2026-05-15', $out['data']['ngay_thu']);
        $this->assertGreaterThan(1100000, $out['data']['vn_x']);
    }

    public function test_xml_renderer_escapes_and_parses_core_response(): void
    {
        $renderer = new XmlTemplateRenderer();
        $xml = $renderer->render('<Root><Name>{{name}}</Name></Root>', ['name' => 'HTX A & B <Đồng Tháp>']);

        $this->assertStringContainsString('HTX A &amp; B &lt;Đồng Tháp&gt;', $xml);

        $parsed = $renderer->parseCoreResponse('<PhanHoi><MLTDiep>001</MLTDiep><TrangThai>DUYET</TrangThai><MaCore>CORE-87-01</MaCore></PhanHoi>');
        $this->assertSame('001', $parsed['mlt_diep']);
        $this->assertSame('DUYET', $parsed['result']);
        $this->assertSame('CORE-87-01', $parsed['core_code']);
    }

    public function test_mvan_client_blocks_public_key_path(): void
    {
        $client = new MvanClient();
        $this->expectException(RuntimeException::class);
        $client->resolveSafePath('public/mvan_private.pem');
    }
}
