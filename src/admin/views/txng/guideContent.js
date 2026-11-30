export const GUIDE_CHAPTERS = [
    {
        id: 'overview',
        title: '1. Tổng quan & Luồng đồng bộ TXNG',
        icon: 'mdi-sprout',
        summary: 'Hiểu quy trình 5 bước để cấu hình và đồng bộ bất kỳ nguồn dữ liệu nào lên Hệ thống TXNG Quốc gia (M-VAN).',
        steps: [
            'Bước 1 — Kết nối M-VAN: Khai báo hồ sơ tỉnh (Đồng Tháp trục VN-2000 105°00′), sinh cặp khóa RSA-2048 và nhập X-Key-Id do Cục CĐS / Netacom cấp.',
            'Bước 2 — Nguồn dữ liệu: Khai báo kết nối Database (MySQL/PostgreSQL/SQL Server), REST API hoặc file CSV/JSON và bấm "Kiểm tra & Dò cột".',
            'Bước 3 — Mẫu XML & XSD: Khai báo mã loại thông điệp (101 Nhà sản xuất, 201 Doanh nghiệp/CSĐG, 401 Nhật ký canh tác...) cùng mẫu XML và XSD kiểm chuẩn.',
            'Bước 4 — Mapping Studio: Ánh xạ cột nguồn vào biến XML, chọn hàm chuẩn hóa (SĐT, CCCD, VN-2000, Từ điển) và bấm "Chạy thử (Dry-run)".',
            'Bước 5 — Đồng bộ & Đối soát: Bấm "Đồng bộ ngay", theo dõi trạng thái Duyệt/Từ chối và xem XML chi tiết tại màn Giám sát.',
        ],
        route: '/',
    },
    {
        id: 'connections',
        title: '2. Kết nối M-VAN & Khóa ký số RSA',
        icon: 'mdi-lan-connect',
        summary: 'Cách sinh cặp khóa RSA-2048, gửi Public Key cho M-VAN và kiểm tra xác thực 3 bước.',
        steps: [
            'Vào menu "Kết nối M-VAN" → bấm "Thêm hồ sơ kết nối". Chọn tỉnh Đồng Tháp (mã 87, kinh tuyến trục VN-2000 = 105.0).',
            'Bấm "Sinh khóa RSA": Hệ thống tự tạo khóa riêng (lưu an toàn ngoài thư mục public/, quyền 600) và khóa công khai.',
            'Bấm "Copy Public Key" và gửi kèm Mã số thuế (MST) đơn vị kết nối cho M-VAN để nhận X-Key-Id.',
            'Nhập X-Key-Id vào hồ sơ kết nối → bấm "Kiểm tra kết nối" (Ping). Cả 3 bước (Tồn tại khóa, Ký nội bộ, Gọi cổng M-VAN) đều xanh là sẵn sàng.',
        ],
        codeSample: `Header xác thực M-VAN tự động sinh bởi hệ thống:
X-Key-Id: <Key ID do M-VAN cấp>
X-TCGP-Timestamp: <Unix UTC timestamp (±5 phút)>
X-TCGP-Signature: Base64(RSA-SHA256(timestamp + raw_json_body))`,
        route: '/connections',
    },
    {
        id: 'data-sources',
        title: '3. Khai báo Nguồn dữ liệu (DB / API / Excel)',
        icon: 'mdi-database-import-outline',
        summary: 'Cách kết nối linh hoạt bất kỳ hệ thống nguồn nào mà không cần viết lại code.',
        steps: [
            'Driver Database: Chọn MySQL/PostgreSQL/SQL Server, nhập thông số kết nối (được mã hóa trước khi lưu) và tên bảng hoặc câu truy vấn SELECT (chỉ đọc).',
            'Driver REST API: Nhập URL endpoint, Bearer Token (nếu có) và đường dẫn JSON chứa mảng dữ liệu (VD: data hoặc result.items).',
            'Driver Excel / CSV / JSON: Đặt file trong storage/app/private/ hoặc dùng dữ liệu mẫu tích hợp sẵn để kiểm thử ngay.',
            'Luôn bấm "Kiểm tra & Dò cột" để hệ thống tự nhận diện danh sách cột nguồn phục vụ màn Mapping Studio.',
        ],
        route: '/data-sources',
    },
    {
        id: 'templates',
        title: '4. Loại thông điệp, Mẫu XML & XSD',
        icon: 'mdi-file-xml-box',
        summary: 'Cách cấu hình mẫu XML bằng cú pháp {{bien}} cho mọi lĩnh vực (Trồng trọt, Thủy sản, Chăn nuôi).',
        steps: [
            'Dùng {{ten_bien}} để chèn giá trị đã chuẩn hóa (hệ thống tự thoát ký tự đặc biệt XML như &, <, >).',
            'Các biến hệ thống tự động có sẵn: {{_sender_tax_code}}, {{_sender_name}}, {{_province_code}}, {{_hinh_thuc}} (MOI hoặc THAY_THE).',
            'Dùng {{#each danh_sach}}...{{/each}} để lặp các phần tử con (VD: danh sách thửa đất hoặc dòng nhật ký trong mùa vụ).',
            'Dán nội dung XSD từ Cục CĐS vào ô XSD để hệ thống tự kiểm tra hợp lệ trước khi gửi lên M-VAN.',
        ],
        codeSample: `<NhaSanXuat>
  <TenNhaSanXuat>{{ten_nha_san_xuat}}</TenNhaSanXuat>
  <SoCCCD>{{cccd}}</SoCCCD>
  <ToaDoVN2000><X>{{vn2000_x}}</X><Y>{{vn2000_y}}</Y></ToaDoVN2000>
</NhaSanXuat>`,
        route: '/message-templates',
    },
    {
        id: 'mapping',
        title: '5. Mapping Studio, Chuẩn hóa & Dry-run',
        icon: 'mdi-vector-link',
        summary: 'Sử dụng bộ hàm biến đổi dữ liệu, từ điển danh mục và chạy thử trước khi gửi thật.',
        steps: [
            'Chọn Kết nối M-VAN, Nguồn dữ liệu, Mẫu XML và Cột khóa chính (key_field) duy nhất cho mỗi bản ghi.',
            'Với mỗi dòng ánh xạ: chọn Cột nguồn → Biến XML đích → Hàm chuẩn hóa (normalize_phone, normalize_cccd, date_ymd, multiply, dictionary_lookup, wgs84_to_vn2000_x/y).',
            'Khi chọn dictionary_lookup, nhập tên nhóm từ điển vào cột Tham số (VD: LOAI_CAY, CHUNG_NHAN).',
            'Bấm "Chạy thử (Dry-run)" để xem kết quả mapping, kiểm tra lỗi thiếu trường bắt buộc và xem trước XML sinh ra ở cột bên phải.',
        ],
        route: '/mapping-studio',
    },
    {
        id: 'monitor',
        title: '6. Tra cứu Mã lỗi M-VAN & Xử lý sự cố',
        icon: 'mdi-alert-decagram-outline',
        summary: 'Giải thích các mã lỗi HTTP / nghiệp vụ từ M-VAN và hướng dẫn khắc phục nhanh.',
        steps: [
            'Hệ thống tự băm payload_hash: dữ liệu không đổi sẽ tự động bỏ qua; dữ liệu đã gửi trước đó nay thay đổi sẽ tự gửi với hình thức THAY_THE.',
            'Khi gặp lỗi 401 hoặc 403, hệ thống tự động ngắt mạch (Circuit Breaker) để tránh gửi lỗi hàng loạt. Sửa xong khóa/Key ID thì bấm "Mở lại mạch đồng bộ" tại Trang chủ.',
        ],
        route: '/sync-monitor',
    },
];

export const MVAN_ERROR_CODES = [
    { code: '400 / REQ-400', meaning: 'Dữ liệu XML sai định dạng hoặc thiếu trường bắt buộc', action: 'Mở Mapping Studio → chạy Dry-run và kiểm tra XSD / trường bắt buộc.', route: '/mapping-studio' },
    { code: '401 / SIGN-001', meaning: 'Sai chữ ký RSA, sai X-Key-Id hoặc lệch giờ server > 5 phút', action: 'Kiểm tra lại X-Key-Id, Public Key đã gửi M-VAN và đồng bộ giờ NTP server.', route: '/connections' },
    { code: '403', meaning: 'Tài khoản TCGP bị khóa hoặc chưa được cấp quyền loại thông điệp', action: 'Liên hệ đầu mối M-VAN kiểm tra trạng thái tài khoản; sau đó mở lại mạch đồng bộ.', route: '/connections' },
    { code: '409 / BIZ-409', meaning: 'Trùng mã thông điệp đã gửi trước đó', action: 'Không cần gửi lại; dùng chức năng Poll / kiểm tra lịch sử để lấy kết quả.', route: '/sync-monitor' },
    { code: '500 / Timeout', meaning: 'Lỗi tạm thời phía cổng M-VAN hoặc gián đoạn mạng', action: 'Chờ vài phút rồi bấm Đồng bộ lại (hệ thống tự bỏ qua bản ghi đã thành công).', route: '/sync-monitor' },
];
