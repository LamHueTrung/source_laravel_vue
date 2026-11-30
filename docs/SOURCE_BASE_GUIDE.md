# HƯỚNG DẪN CHUẨN HÓA SOURCE BASE & QUY TRÌNH PHÁT TRIỂN MODULE

Tài liệu này là **quy chuẩn bắt buộc** cho toàn bộ lập trình viên tham gia dự án, đảm bảo dù có 2 hay 20 người cùng phát triển vẫn giữ **100% tính thống nhất về giao diện, luồng CRUD, cách gọi API, chuẩn validate và hạn chế tối đa xung đột Git**.

---

## 1. Luồng Xử Lý Chuẩn (End-to-End Flow)

```mermaid
flowchart LR
    UI["Vue 3 View\n(BaseCrudPage + BaseFormDialog)"] --> Composable["useCrudModule.js\n(Search, Filter, Paging, Scroll)"]
    Composable --> Config["config/modules/*.config.js\n(idModule, idAction, API URLs)"]
    Composable --> ApiSvc["services/api.service.js\n(Axios + Error Extractor)"]
    ApiSvc -->|HTTPS + Bearer| Route["routes/api/{domain}.php"]
    Route --> MW["Middleware\n(auth:sanctum + permission)"]
    MW --> Req["FormRequest\n(Store* / Update*)"]
    Req --> Ctrl["Thin Controller\n(Chỉ điều phối + AuditLog)"]
    Ctrl --> Svc["Service extends BaseCrudService\n(Toàn bộ Business Logic)"]
    Svc --> Model["Eloquent Model\n(select tường minh + with)"]
```

---

## 2. Quy Trình 8 Bước Xây Dựng Một Module Mới

Ví dụ xây dựng module **Cơ sở xí nghiệp** (`irrigation.co_so`):

1. **Bước 1 – Database Migration (Bắt buộc)**:
   - Tạo file migration mới trong `database/migrations/` để tạo/sửa bảng.
   - **QUY TẮC AN TOÀN DB**: Chỉ tạo file migration và review trước. **Tuyệt đối không chạy** `migrate:fresh`, `migrate:refresh`, `migrate:rollback`, `db:wipe`, `truncate` trên môi trường có dữ liệu.
2. **Bước 2 – Eloquent Model (`app/Models/`)**:
   - Khai báo đầy đủ `$table`, `$fillable`, `casts()`, và các relationship (`belongsTo`, `hasMany`).
3. **Bước 3 – Tách riêng FormRequest (`app/Http/Requests/{Module}/`)**:
   - Luôn tách 2 file riêng: `Store{Module}Request.php` và `Update{Module}Request.php`.
   - Validate đầy đủ kiểu dữ liệu, độ dài, `email:rfc`, `regex` số điện thoại, số thập phân (`decimal:0,2` hoặc `decimal:0,7` cho tọa độ), `unique` (có ignore `id` khi update).
4. **Bước 4 – Service Layer (`app/Services/{Module}Service.php`)**:
   - Kế thừa `BaseCrudService`.
   - Khai báo `baseQuery()` với `select([...])` tường minh và `with([...])` (cấm `select *`, tránh N+1).
   - Tách riêng 2 hàm `create()` và `update()`.
   - Override `ensureCanDelete()` để kiểm tra tồn tại và ràng buộc khóa ngoại trước khi xóa.
5. **Bước 5 – Thin Controller (`app/Http/Controllers/Api/V1/{Module}Controller.php`)**:
   - Không viết query hay logic nghiệp vụ trong Controller.
   - Chỉ nhận `FormRequest` -> gọi `Service` -> ghi `AuditLogService` -> trả `JsonResponse` / `StreamedResponse`.
6. **Bước 6 – Khai báo Route theo phân hệ (`routes/api/{domain}.php`)**:
   - Không dồn toàn bộ route vào 1 file duy nhất để tránh Git conflict.
   - Gắn middleware `permission:{idAction}` cho từng endpoint.
7. **Bước 7 – Tạo file Config riêng cho Frontend (`src/admin/config/modules/{module}.config.js`)**:
   - Khai báo tập trung: `idModule`, `idAction`, `route`, `api` endpoints, `titleKey`, `columns`.
   - **Cấm** gọi `axios.get('/...')` trực tiếp trong component; mọi lời gọi API phải đi qua `ApiService` (`src/admin/services/api.service.js`) và URL lấy từ file `*.config.js`.
8. **Bước 8 – Xây dựng View (`src/admin/views/{domain}/{Module}View.vue`)**:
   - Sử dụng `BaseCrudPage.vue`, `BaseFormDialog.vue`, `useCrudModule.js` và bộ rule `src/shared/validators.js`.
   - Tham khảo chuẩn mẫu tại `src/admin/views/irrigation/CoSoXiNghiepView.vue`.

---

## 3. Bộ Rule Bắt Buộc Khi Lập Trình

| Nhóm | Quy tắc bắt buộc |
| :--- | :--- |
| **Validate 2 lớp** | Validate ở cả Frontend (`src/shared/validators.js` + `BaseFormDialog`) và Backend (`Store*Request` / `Update*Request`). |
| **Check số thập phân** | FE dùng `validators.decimal(maxDecimals, label)`; BE dùng `['numeric', 'decimal:0,2']` (hoặc `decimal:0,7` cho `lat`/`lng`). |
| **Check Email & Phone** | FE dùng `validators.email`, `validators.phone`; BE dùng `email:rfc` và `regex`. |
| **Check trước khi xóa** | Luôn kiểm tra bản ghi tồn tại (`findOrFail`) và kiểm tra dữ liệu liên kết trong `ensureCanDelete()` trước khi xóa. |
| **Tách Create & Update** | Bắt buộc tách riêng `handleCreate()` / `handleUpdate()` ở FE và `create()` / `update()` + `Store*Request` / `Update*Request` ở BE. |
| **Business Logic** | 100% đặt trong `app/Services/*Service.php`. Controller chỉ điều phối. |
| **Database Migration** | Mọi thay đổi schema phải tạo Migration file mới. Không chạy các lệnh phá hủy dữ liệu (`migrate:fresh`, `refresh`, `rollback`, `db:wipe`). |
| **GIS & ECharts (Vue 3)** | Bắt buộc dùng `shallowRef` và `markRaw` (qua `useOpenLayers.js`, `useECharts.js`), luôn cleanup/dispose trong `onBeforeUnmount`. |

---

## 4. Quy Cách Đặt Tên Chuẩn (Naming Conventions)

### 4.1. `idModule` và `idAction` (Phân quyền động)
- **`idModule`**: `{domain}.{module_snake}`
  - Ví dụ: `irrigation.co_so`, `irrigation.cong_trinh`, `irrigation.kenh_rach`, `account.users`, `system.config`.
- **`idAction`**: `{module_code}.{action}` (action chuẩn: `view`, `create`, `update`, `delete`, `import`, `export`, `manage`)
  - Ví dụ: `co_so.view`, `co_so.manage`, `users.view`, `roles.manage`.

### 4.2. Router & API Endpoints
- **Frontend Route Path**: `kebab-case` (ví dụ: `/co-so-xi-nghiep`, `/cong-trinh-thuy-loi`).
- **Frontend Route Name**: `kebab-case` ngắn gọn (ví dụ: `co-so`, `cong-trinh`).
- **Backend API Endpoint**: `/api/v1/{resource-plural-kebab}`:
  - `GET /api/v1/co-so-xi-nghieps` (Danh sách + tìm kiếm + lọc + phân trang)
  - `POST /api/v1/co-so-xi-nghieps` (Tạo mới)
  - `PUT /api/v1/co-so-xi-nghieps/{id}` (Cập nhật)
  - `DELETE /api/v1/co-so-xi-nghieps/{id}` (Xóa)
  - `GET /api/v1/co-so-xi-nghieps/export` (Xuất CSV/Excel)
  - `POST /api/v1/co-so-xi-nghieps/import` (Nhập dữ liệu)

### 4.3. Title, Label & Đa ngôn ngữ (i18n)
- Khai báo đồng thời trong `src/locales/vi.json` và `src/locales/en.json`.
- Quy ước key:
  - Dùng chung: `app.{action}` (`app.create`, `app.save`, `app.delete`...)
  - Menu & Tiêu đề trang: `nav.{moduleCamel}` (`nav.coSo`, `nav.congTrinh`...)
  - Label trường bắt buộc luôn có dấu `*` ở cuối (ví dụ: `Mã cơ sở *`).
