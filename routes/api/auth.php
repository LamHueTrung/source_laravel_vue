<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\SystemConfigController;
use App\Http\Controllers\Api\V1\TwoFactorAuthController;
use App\Http\Controllers\Api\V1\UploadController;
use Illuminate\Support\Facades\Route;

// Public endpoints (có giới hạn tần suất chặt để chống brute-force / spam)
Route::get('/system-configs/public', [SystemConfigController::class, 'publicConfigs']);

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
});

// Media public/private kiểm tra quyền trong UploadController::show
Route::get('/media/{uuid}', [UploadController::class, 'show'])->whereUuid('uuid');

Route::middleware(['auth:sanctum', 'session.timeout'])->group(function (): void {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    Route::post('/auth/locale', [AuthController::class, 'updateLocale']);

    // Xác thực 2 lớp (2FA)
    Route::prefix('auth/2fa')->group(function (): void {
        Route::get('/status', [TwoFactorAuthController::class, 'status']);
        Route::post('/setup', [TwoFactorAuthController::class, 'setup']);
        Route::post('/enable', [TwoFactorAuthController::class, 'enable']);
        Route::post('/disable', [TwoFactorAuthController::class, 'disable']);
        Route::post('/step-up', [TwoFactorAuthController::class, 'verifyStepUp']);
    });
});
