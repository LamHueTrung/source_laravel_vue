<?php

namespace Database\Seeders;

use App\Models\TxngConnection;
use App\Models\TxngDataSource;
use App\Models\TxngDictionary;
use App\Models\TxngMappingProfile;
use App\Models\TxngMessageTemplate;
use App\Services\Txng\DataSourceConnector;
use Illuminate\Database\Seeder;

class TxngDemoSeeder extends Seeder
{
    public function run(): void
    {
        $conn = TxngConnection::updateOrCreate(
            ['province_code' => '87', 'environment' => 'uat'],
            [
                'name' => 'Kết nối M-VAN UAT — Tỉnh Đồng Tháp',
                'province_name' => 'Đồng Tháp',
                'base_url' => 'https://uat-txngmvan.netacom.vn',
                'sender_tax_code' => '1400000000',
                'sender_name' => 'Sở Nông nghiệp và Môi trường tỉnh Đồng Tháp',
                'vn2000_meridian' => 105.00,
                'province_bounds' => ['lat' => [10.1, 11.0], 'lng' => [105.1, 106.0]],
                'is_active' => true,
            ]
        );

        $connector = app(DataSourceConnector::class);
        $sampleRows = [
            [
                'ma_ho' => 'DT-NH-0001',
                'ten_nong_ho' => 'Nguyễn Văn Minh',
                'so_cccd' => '087085001234',
                'so_dt' => '+84 912 345 678',
                'ma_vung' => 'VN-DTOR-0001',
                'loai_cay' => 'Xoài Cát Chu',
                'dien_tich_ha' => 1.85,
                'toa_do' => '10.4552,105.6328',
                'ngay_thu_hoach' => '15/05/2026',
            ],
            [
                'ma_ho' => 'DT-NH-0002',
                'ten_nong_ho' => 'Trần Thị Lan',
                'so_cccd' => '087190005678',
                'so_dt' => '0987654321',
                'ma_vung' => 'VN-DTOR-0002',
                'loai_cay' => 'Sen Đồng Tháp',
                'dien_tich_ha' => 2.40,
                'toa_do' => '10.6781,105.5123',
                'ngay_thu_hoach' => '20/06/2026',
            ],
        ];

        $source = TxngDataSource::updateOrCreate(
            ['name' => 'Dữ liệu mẫu Nông hộ Đồng Tháp (Excel/JSON)'],
            [
                'driver' => 'excel',
                'config_encrypted' => $connector->encryptConfig(['inline_rows' => $sampleRows]),
                'query_or_endpoint' => 'inline_sample_dongthap.json',
                'sample_schema' => array_keys($sampleRows[0]),
                'description' => 'Nguồn dữ liệu mẫu tích hợp sẵn để kiểm thử Mapping Studio & Dry-run.',
                'is_active' => true,
            ]
        );

        $tpl101 = TxngMessageTemplate::updateOrCreate(
            ['type_code' => '101'],
            [
                'name' => 'Đăng ký / Thay đổi Nhà sản xuất (Nông hộ)',
                'domain_group' => 'trong_trot',
                'xml_template' => <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<TDiep>
    <TTChung>
        <MLTDiep>101</MLTDiep>
        <MSTDonViKetNoi>{{_sender_tax_code}}</MSTDonViKetNoi>
        <TenDonViKetNoi>{{_sender_name}}</TenDonViKetNoi>
        <HinhThuc>{{_hinh_thuc}}</HinhThuc>
    </TTChung>
    <DLieu>
        <NhaSanXuat>
            <MaThamChieu>{{ma_tham_chieu}}</MaThamChieu>
            <TenNhaSanXuat>{{ten_nha_san_xuat}}</TenNhaSanXuat>
            <SoCCCD>{{cccd}}</SoCCCD>
            <SoDienThoai>{{so_dien_thoai}}</SoDienThoai>
            <MaVungTrong>{{ma_vung_trong}}</MaVungTrong>
            <SanPham>{{san_pham}}</SanPham>
            <DienTichHa>{{dien_tich_ha}}</DienTichHa>
            <ToaDoVN2000>
                <X>{{vn2000_x}}</X>
                <Y>{{vn2000_y}}</Y>
            </ToaDoVN2000>
            <NgayThuHoachDuKien>{{ngay_thu_hoach}}</NgayThuHoachDuKien>
        </NhaSanXuat>
    </DLieu>
</TDiep>
XML,
                'description' => 'Thông điệp 101 chuẩn M-VAN cho Nhà sản xuất / Nông hộ.',
                'is_active' => true,
            ]
        );

        TxngMessageTemplate::updateOrCreate(
            ['type_code' => '201'],
            [
                'name' => 'Đăng ký / Thay đổi Doanh nghiệp & Cơ sở đóng gói',
                'domain_group' => 'doanh_nghiep',
                'xml_template' => <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<TDiep>
    <TTChung>
        <MLTDiep>201</MLTDiep>
        <MSTDonViKetNoi>{{_sender_tax_code}}</MSTDonViKetNoi>
    </TTChung>
    <DLieu>
        <DoanhNghiep>
            <MaSoThue>{{ma_so_thue}}</MaSoThue>
            <TenDoanhNghiep>{{ten_doanh_nghiep}}</TenDoanhNghiep>
            <Email>{{email}}</Email>
            <SoDienThoai>{{so_dien_thoai}}</SoDienThoai>
            <MaCoSoDongGoi>{{ma_csdg}}</MaCoSoDongGoi>
            <CongSuatTanNam>{{cong_suat_tan_nam}}</CongSuatTanNam>
        </DoanhNghiep>
    </DLieu>
</TDiep>
XML,
                'description' => 'Thông điệp 201 đăng ký Doanh nghiệp / Cơ sở đóng gói.',
                'is_active' => true,
            ]
        );

        TxngMessageTemplate::updateOrCreate(
            ['type_code' => '401'],
            [
                'name' => 'Nhật ký canh tác trồng trọt theo mùa vụ',
                'domain_group' => 'trong_trot',
                'depends_on_type_code' => '101',
                'xml_template' => <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<TDiep>
    <TTChung>
        <MLTDiep>401</MLTDiep>
        <MSTDonViKetNoi>{{_sender_tax_code}}</MSTDonViKetNoi>
    </TTChung>
    <DLieu>
        <NhatKyMuaVu>
            <SoCCCD>{{cccd}}</SoCCCD>
            <MuaVu>{{mua_vu}}</MuaVu>
            <NgayThucHien>{{ngay_thuc_hien}}</NgayThucHien>
            <CongViec>{{cong_viec}}</CongViec>
            <GhiChu>{{ghi_chu}}</GhiChu>
        </NhatKyMuaVu>
    </DLieu>
</TDiep>
XML,
                'description' => 'Thông điệp 401 gửi Nhật ký canh tác (yêu cầu 101 đã DUYET).',
                'is_active' => true,
            ]
        );

        TxngMappingProfile::updateOrCreate(
            ['name' => 'Mapping mẫu 101 — Nông hộ Đồng Tháp'],
            [
                'connection_id' => $conn->id,
                'data_source_id' => $source->id,
                'message_template_id' => $tpl101->id,
                'key_field' => 'ma_ho',
                'field_mappings' => [
                    ['source' => 'ma_ho', 'target' => 'ma_tham_chieu', 'transform' => 'trim', 'required' => true],
                    ['source' => 'ten_nong_ho', 'target' => 'ten_nha_san_xuat', 'transform' => 'trim', 'required' => true],
                    ['source' => 'so_cccd', 'target' => 'cccd', 'transform' => 'normalize_cccd', 'required' => true],
                    ['source' => 'so_dt', 'target' => 'so_dien_thoai', 'transform' => 'normalize_phone', 'required' => true],
                    ['source' => 'ma_vung', 'target' => 'ma_vung_trong', 'transform' => 'uppercase', 'required' => true],
                    ['source' => 'loai_cay', 'target' => 'san_pham', 'transform' => 'dictionary_lookup', 'transform_arg' => 'LOAI_CAY', 'required' => true],
                    ['source' => 'dien_tich_ha', 'target' => 'dien_tich_ha', 'transform' => 'none', 'required' => false],
                    ['source' => 'toa_do', 'target' => 'vn2000_x', 'transform' => 'wgs84_to_vn2000_x', 'required' => false],
                    ['source' => 'toa_do', 'target' => 'vn2000_y', 'transform' => 'wgs84_to_vn2000_y', 'required' => false],
                    ['source' => 'ngay_thu_hoach', 'target' => 'ngay_thu_hoach', 'transform' => 'date_ymd', 'required' => false],
                ],
                'is_active' => true,
            ]
        );

        foreach ([
            ['category' => 'LOAI_CAY', 'source_value' => 'Xoài Cát Chu', 'target_code' => 'DT-XOAI-CC', 'target_name' => 'Xoài Cát Chu'],
            ['category' => 'LOAI_CAY', 'source_value' => 'Sen Đồng Tháp', 'target_code' => 'DT-SEN', 'target_name' => 'Sen'],
            ['category' => 'LOAI_CAY', 'source_value' => 'Lúa ST25', 'target_code' => 'LUA-ST25', 'target_name' => 'Lúa ST25'],
            ['category' => 'CHUNG_NHAN', 'source_value' => 'VietGap', 'target_code' => 'VIETGAP', 'target_name' => 'VietGAP'],
        ] as $dict) {
            TxngDictionary::updateOrCreate(
                ['category' => $dict['category'], 'source_value' => $dict['source_value']],
                ['target_code' => $dict['target_code'], 'target_name' => $dict['target_name'], 'status' => 'approved']
            );
        }
    }
}
