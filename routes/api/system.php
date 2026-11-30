<?php

use App\Http\Controllers\Api\V1\ActionController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\DonViHanhChinhController;
use App\Http\Controllers\Api\V1\ModuleController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SecurityController;
use App\Http\Controllers\Api\V1\SystemConfigController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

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

    // Upload an toàn (File & Image)
    Route::post('/uploads/file', [UploadController::class, 'uploadFile']);
    Route::post('/uploads/image', [UploadController::class, 'uploadImage']);
});
