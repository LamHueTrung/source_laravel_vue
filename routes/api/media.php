<?php

use App\Http\Controllers\Api\V1\MediaUploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('media')->group(function (): void {
    // Route nhận PUT binary khi chạy môi trường dev (APP_ENV != production), bảo vệ bằng signed URL
    Route::put('/local-upload', [MediaUploadController::class, 'localUpload'])
        ->middleware('signed')
        ->name('api.v1.media.local-upload');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/quota', [MediaUploadController::class, 'quota'])
            ->name('api.v1.media.quota');
        Route::post('/presign', [MediaUploadController::class, 'presign'])
            ->name('api.v1.media.presign');
        Route::post('/confirm', [MediaUploadController::class, 'confirm'])
            ->name('api.v1.media.confirm');
        Route::get('/{uuid}/url', [MediaUploadController::class, 'url'])
            ->name('api.v1.media.url');
        Route::delete('/{uuid}', [MediaUploadController::class, 'destroy'])
            ->name('api.v1.media.destroy');
    });
});
