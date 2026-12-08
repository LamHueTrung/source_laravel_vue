<?php

use App\Http\Controllers\Api\V1\ActionController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\DiaDiemGisController;
use App\Http\Controllers\Api\V1\DonViHanhChinhController;
use App\Http\Controllers\Api\V1\MapTileCacheController;
use App\Http\Controllers\Api\V1\ModuleController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SecurityController;
use App\Http\Controllers\Api\V1\SongKenhRachController;
use App\Http\Controllers\Api\V1\SystemConfigController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\VungDuaController;
use Illuminate\Support\Facades\Route;

// Tile ảnh PNG 256x256 cho lớp bản đồ Sông, Kênh rạch & Vùng dừa (cache trình duyệt)
Route::get('/song-kenh-rach/tiles/{group}/{z}/{x}/{y}.png', [SongKenhRachController::class, 'tile'])
    ->where(['group' => 'all|song|kenh-rach', 'z' => '[0-9]+', 'x' => '[0-9]+', 'y' => '[0-9]+']);
Route::get('/vung-dua/tiles/{group}/{z}/{x}/{y}.png', [VungDuaController::class, 'tile'])
    ->where(['group' => 'all', 'z' => '[0-9]+', 'x' => '[0-9]+', 'y' => '[0-9]+']);

Route::middleware(['auth:sanctum', 'session.timeout'])->group(function (): void {
    // Quản lý tài khoản
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view');
    Route::get('/users/{user}', [UserController::class, 'show'])->middleware('permission:users.view');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create');
    Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.update');
    Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->middleware('permission:users.update');
    Route::post('/users/{user}/unlock', [UserController::class, 'unlock'])->middleware('permission:users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete');

    // Phân quyền động (Roles & Permissions)
    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view|users.view');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->middleware('permission:roles.view');
    Route::get('/permissions', [RoleController::class, 'permissions'])->middleware('permission:roles.view');
    Route::get('/permissions/tree', [RoleController::class, 'permissionTree'])->middleware('permission:roles.view');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.create');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.delete');

    // Quản lý Module & Action động
    Route::get('/modules/tree', [ModuleController::class, 'tree'])->middleware('permission:modules.view|roles.view');
    Route::get('/modules', [ModuleController::class, 'index'])->middleware('permission:modules.view');
    Route::get('/modules/{module}', [ModuleController::class, 'show'])->middleware('permission:modules.view');
    Route::post('/modules', [ModuleController::class, 'store'])->middleware('permission:modules.create');
    Route::put('/modules/{module}', [ModuleController::class, 'update'])->middleware('permission:modules.update');
    Route::put('/modules/{module}/actions', [ModuleController::class, 'syncActions'])->middleware('permission:modules.update');
    Route::delete('/modules/{module}', [ModuleController::class, 'destroy'])->middleware('permission:modules.delete');

    Route::get('/actions', [ActionController::class, 'index'])->middleware('permission:actions.view|modules.view');
    Route::get('/actions/{action}', [ActionController::class, 'show'])->middleware('permission:actions.view');
    Route::post('/actions', [ActionController::class, 'store'])->middleware('permission:actions.create');
    Route::put('/actions/{action}', [ActionController::class, 'update'])->middleware('permission:actions.update');
    Route::delete('/actions/{action}', [ActionController::class, 'destroy'])->middleware('permission:actions.delete');

    // Cấu hình hệ thống & An toàn thông tin
    Route::get('/system-configs', [SystemConfigController::class, 'index'])->middleware('permission:system.config|system.view');
    Route::put('/system-configs', [SystemConfigController::class, 'bulkUpdate'])->middleware(['permission:system.config', '2fa.stepup']);
    Route::get('/security/overview', [SecurityController::class, 'overview'])->middleware('permission:security.view');
    Route::get('/security/summary', [SecurityController::class, 'summary'])->middleware('permission:security.view');
    Route::get('/security/audit-logs', [SecurityController::class, 'auditLogs'])->middleware('permission:security.view');
    Route::get('/security/login-logs', [SecurityController::class, 'loginLogs'])->middleware('permission:security.view');
    Route::get('/security/supabase-status', [SecurityController::class, 'supabaseStatus'])->middleware('permission:security.view');
    Route::get('/security/supabase-logs', [SecurityController::class, 'supabaseLogs'])->middleware('permission:security.view');
    Route::delete('/security/supabase-logs/{uuid}', [SecurityController::class, 'deleteSupabaseMedia'])->middleware('permission:security.view');
    Route::post('/security/supabase-cleanup-temp', [SecurityController::class, 'cleanupSupabaseTemp'])->middleware('permission:security.view');

    // Nhật ký thao tác (Audit Logs)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit_logs.view');
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->middleware('permission:audit_logs.view');

    // Quản lý Đơn vị hành chính
    Route::get('/don-vi-hanh-chinh/provinces', [DonViHanhChinhController::class, 'provinces']);
    Route::get('/don-vi-hanh-chinh/wards', [DonViHanhChinhController::class, 'wards']);
    Route::get('/don-vi-hanh-chinh/boundaries', [DonViHanhChinhController::class, 'boundaries']);
    Route::get('/don-vi-hanh-chinh/tree', [DonViHanhChinhController::class, 'tree'])->middleware('permission:don_vi_hanh_chinh.view');
    Route::get('/don-vi-hanh-chinh/parents', [DonViHanhChinhController::class, 'parents'])->middleware('permission:don_vi_hanh_chinh.view|don_vi_hanh_chinh.create|don_vi_hanh_chinh.update');
    Route::get('/don-vi-hanh-chinh/detail/{id}', [DonViHanhChinhController::class, 'detail'])->middleware('permission:don_vi_hanh_chinh.view|don_vi_hanh_chinh.update');
    Route::post('/don-vi-hanh-chinh', [DonViHanhChinhController::class, 'store'])->middleware('permission:don_vi_hanh_chinh.create');
    Route::put('/don-vi-hanh-chinh/{id}', [DonViHanhChinhController::class, 'update'])->middleware('permission:don_vi_hanh_chinh.update');
    Route::delete('/don-vi-hanh-chinh/{id}', [DonViHanhChinhController::class, 'destroy'])->middleware('permission:don_vi_hanh_chinh.delete');

    // Quản lý Sông, Kênh rạch (có Polygon GIS)
    Route::get('/song-kenh-rach', [SongKenhRachController::class, 'index'])->middleware('permission:song_kenh_rach.view');
    Route::get('/song-kenh-rach/map-layer', [SongKenhRachController::class, 'mapLayer'])->middleware('permission:song_kenh_rach.view');
    Route::get('/song-kenh-rach/identify', [SongKenhRachController::class, 'identify'])->middleware('permission:song_kenh_rach.view');
    Route::get('/song-kenh-rach/{id}', [SongKenhRachController::class, 'show'])->middleware('permission:song_kenh_rach.view|song_kenh_rach.update');
    Route::post('/song-kenh-rach', [SongKenhRachController::class, 'store'])->middleware('permission:song_kenh_rach.create');
    Route::put('/song-kenh-rach/{id}', [SongKenhRachController::class, 'update'])->middleware('permission:song_kenh_rach.update');
    Route::delete('/song-kenh-rach/{id}', [SongKenhRachController::class, 'destroy'])->middleware('permission:song_kenh_rach.delete');

    // Quản lý Cache Tile bản đồ
    Route::get('/map-tile-cache', [MapTileCacheController::class, 'index'])->middleware('permission:map_tile_cache.view');
    Route::get('/map-tile-cache/status', [MapTileCacheController::class, 'status'])->middleware('permission:map_tile_cache.view');
    Route::post('/map-tile-cache/precache', [MapTileCacheController::class, 'precache'])->middleware('permission:map_tile_cache.update');
    Route::post('/map-tile-cache/cancel', [MapTileCacheController::class, 'cancel'])->middleware('permission:map_tile_cache.update');
    Route::delete('/map-tile-cache/{layerKey}', [MapTileCacheController::class, 'destroy'])->middleware('permission:map_tile_cache.delete');

    // Quản lý Vùng dừa (có Polygon GIS)
    Route::get('/vung-dua', [VungDuaController::class, 'index'])->middleware('permission:vung_dua.view');
    Route::get('/vung-dua/extent', [VungDuaController::class, 'extent'])->middleware('permission:vung_dua.view');
    Route::get('/vung-dua/identify', [VungDuaController::class, 'identify'])->middleware('permission:vung_dua.view');
    Route::get('/vung-dua/{id}', [VungDuaController::class, 'show'])->middleware('permission:vung_dua.view|vung_dua.update');
    Route::post('/vung-dua', [VungDuaController::class, 'store'])->middleware('permission:vung_dua.create');
    Route::put('/vung-dua/{id}', [VungDuaController::class, 'update'])->middleware('permission:vung_dua.update');
    Route::delete('/vung-dua/{id}', [VungDuaController::class, 'destroy'])->middleware('permission:vung_dua.delete');

    // Quản lý Địa điểm & Đo đạc GIS
    Route::get('/dia-diem-gis', [DiaDiemGisController::class, 'index'])->middleware('permission:dia_diem_gis.view');
    Route::get('/dia-diem-gis/map-layer', [DiaDiemGisController::class, 'mapLayer'])->middleware('permission:dia_diem_gis.view');
    Route::get('/dia-diem-gis/{id}', [DiaDiemGisController::class, 'show'])->middleware('permission:dia_diem_gis.view|dia_diem_gis.update');
    Route::post('/dia-diem-gis', [DiaDiemGisController::class, 'store'])->middleware('permission:dia_diem_gis.create');
    Route::put('/dia-diem-gis/{id}', [DiaDiemGisController::class, 'update'])->middleware('permission:dia_diem_gis.update');
    Route::delete('/dia-diem-gis/{id}', [DiaDiemGisController::class, 'destroy'])->middleware('permission:dia_diem_gis.delete');

    // Upload an toàn (File & Image)
    Route::post('/uploads/file', [UploadController::class, 'uploadFile']);
    Route::post('/uploads/image', [UploadController::class, 'uploadImage']);
});
