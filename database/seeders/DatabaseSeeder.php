<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\SystemConfig;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed chuẩn RBAC (Actions, Modules, Permissions, Roles)
        $this->call(RbacSeeder::class);

        // 2. Seed Admin User mặc định
        $superAdminRole = Role::query()->where('code', 'super_admin')->first();

        $admin = User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Quản trị viên',
                'email' => 'admin@txng.local',
                'phone' => '02773851000',
                'password' => 'Admin@123456',
                'is_active' => true,
                'locale' => 'vi',
            ]
        );
        if ($superAdminRole) {
            $admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }

        // 3. Seed System Configs (hợp nhất vào bảng system_configs)
        $configs = [
            ['key' => 'app_name', 'group' => 'general', 'value' => 'TXNG Sync Hub — Đồng Tháp', 'type' => 'string', 'label' => 'Tên hệ thống', 'is_public' => true],
            ['key' => 'app_subtitle', 'group' => 'general', 'value' => 'Cổng Đồng bộ Dữ liệu Truy xuất Nguồn gốc Quốc gia', 'type' => 'string', 'label' => 'Mô tả phụ hệ thống', 'is_public' => true],
            ['key' => 'app_logo', 'group' => 'general', 'value' => '', 'type' => 'image', 'label' => 'Logo hệ thống', 'is_public' => true],
            ['key' => 'app_primary_color', 'group' => 'general', 'value' => '#1d5fe8', 'type' => 'color', 'label' => 'Màu chủ đạo hệ thống', 'is_public' => true],
            ['key' => 'app_bg_color', 'group' => 'general', 'value' => '#edf2fb', 'type' => 'color', 'label' => 'Màu nền hệ thống', 'is_public' => true],
            ['key' => 'default_locale', 'group' => 'general', 'value' => 'vi', 'type' => 'string', 'label' => 'Ngôn ngữ mặc định', 'is_public' => true],
            ['key' => 'security_max_login_attempts', 'group' => 'security', 'value' => '5', 'type' => 'integer', 'label' => 'Số lần đăng nhập sai tối đa', 'is_public' => false],
            ['key' => 'security_lockout_minutes', 'group' => 'security', 'value' => '15', 'type' => 'integer', 'label' => 'Thời gian khóa tài khoản (phút)', 'is_public' => false],
            ['key' => 'security_require_2fa_admin', 'group' => 'security', 'value' => '0', 'type' => 'boolean', 'label' => 'Bắt buộc 2FA với quản trị viên', 'is_public' => false],
            ['key' => 'security_force_change_password_first_login', 'group' => 'security', 'value' => '1', 'type' => 'boolean', 'label' => 'Đổi mật khẩu lần đầu', 'is_public' => false],
            ['key' => 'security_strong_password', 'group' => 'security', 'value' => '1', 'type' => 'boolean', 'label' => 'Mật khẩu mạnh', 'is_public' => false],
            ['key' => 'security_password_min_length', 'group' => 'security', 'value' => '8', 'type' => 'integer', 'label' => 'Độ dài tối thiểu mật khẩu', 'is_public' => false],
            ['key' => 'security_password_expire_days', 'group' => 'security', 'value' => '90', 'type' => 'integer', 'label' => 'Hết hạn mật khẩu (ngày)', 'is_public' => false],
            ['key' => 'security_password_grace_days', 'group' => 'security', 'value' => '7', 'type' => 'integer', 'label' => 'Ân hạn mật khẩu hết hạn (ngày)', 'is_public' => false],
            // Chính sách mật khẩu
            ['key' => 'password_min_length', 'group' => 'password', 'value' => '8', 'type' => 'integer', 'label' => 'Độ dài mật khẩu tối thiểu', 'is_public' => false],
            ['key' => 'password_require_uppercase', 'group' => 'password', 'value' => '1', 'type' => 'boolean', 'label' => 'Bắt buộc chữ in hoa (A-Z)', 'is_public' => false],
            ['key' => 'password_require_lowercase', 'group' => 'password', 'value' => '1', 'type' => 'boolean', 'label' => 'Bắt buộc chữ thường (a-z)', 'is_public' => false],
            ['key' => 'password_require_number', 'group' => 'password', 'value' => '1', 'type' => 'boolean', 'label' => 'Bắt buộc chữ số (0-9)', 'is_public' => false],
            ['key' => 'password_require_special', 'group' => 'password', 'value' => '0', 'type' => 'boolean', 'label' => 'Bắt buộc ký tự đặc biệt', 'is_public' => false],
            ['key' => 'password_expire_days', 'group' => 'password', 'value' => '90', 'type' => 'integer', 'label' => 'Thời hạn đổi mật khẩu (ngày, 0 = không giới hạn)', 'is_public' => false],
            // Cấu hình nhật ký hệ thống
            ['key' => 'log_audit_enabled', 'group' => 'logging', 'value' => '1', 'type' => 'boolean', 'label' => 'Bật ghi nhật ký thao tác (Audit Log)', 'is_public' => false],
            ['key' => 'log_login_enabled', 'group' => 'logging', 'value' => '1', 'type' => 'boolean', 'label' => 'Bật ghi nhật ký đăng nhập (Login Log)', 'is_public' => false],
            ['key' => 'log_audit_retention_days', 'group' => 'logging', 'value' => '180', 'type' => 'integer', 'label' => 'Lưu trữ nhật ký thao tác (ngày)', 'is_public' => false],
            ['key' => 'log_error_retention_days', 'group' => 'logging', 'value' => '90', 'type' => 'integer', 'label' => 'Lưu trữ nhật ký lỗi hệ thống (ngày)', 'is_public' => false],
            ['key' => 'log_mask_sensitive_fields', 'group' => 'logging', 'value' => '1', 'type' => 'boolean', 'label' => 'Tự động ẩn dữ liệu nhạy cảm trong log', 'is_public' => false],
        ];
        foreach ($configs as $config) {
            SystemConfig::query()->updateOrCreate(['key' => $config['key']], $config);
        }
    }
}
