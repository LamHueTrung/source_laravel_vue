<?php

use App\Http\Controllers\Api\V1\SatelliteAiController;
use Illuminate\Support\Facades\Route;

Route::prefix('satellite-ai')->group(function (): void {
    // Raster Tile PNG 256x256 (sử dụng Cache Index) & tra cứu popup /identify
    Route::get('/tiles/{layer}/{z}/{x}/{y}.png', [SatelliteAiController::class, 'tilePng'])
        ->whereNumber(['z', 'x', 'y']);
    Route::get('/identify', [SatelliteAiController::class, 'identify']);
    Route::post('/tiles/clear-cache', [SatelliteAiController::class, 'clearCache']);

    // Quản lý nhận diện & Đồng bộ Release
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/summary', [SatelliteAiController::class, 'summary']);
        Route::post('/detect', [SatelliteAiController::class, 'detect']);
        Route::post('/refine-vung-dua', [SatelliteAiController::class, 'refineVungDua']);
        Route::get('/detect/status', [SatelliteAiController::class, 'detectStatus']);
        Route::post('/sync-release', [SatelliteAiController::class, 'syncRelease']);
    });
});
