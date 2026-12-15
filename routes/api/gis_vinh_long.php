<?php

use App\Http\Controllers\Api\VinhLongGisController;
use Illuminate\Support\Facades\Route;

Route::prefix('gis-vinh-long')->group(function (): void {
    // PostGIS Vector Tiles (.pbf) cho 3 lớp dày đặc: planning, roads-bridges, buildings
    Route::get('/tiles/{layer}/{z}/{x}/{y}.pbf', [VinhLongGisController::class, 'tile'])
        ->whereNumber(['z', 'x', 'y']);

    // GeoJSON API theo bbox & bộ lọc
    Route::get('/bridge-loads', [VinhLongGisController::class, 'bridgeLoads']);
    Route::get('/retail-pois', [VinhLongGisController::class, 'retailPois']);

    // Tra cứu chi tiết 1 feature thuộc bất kỳ lớp nào
    Route::get('/features/{layer}/{id}', [VinhLongGisController::class, 'detail'])
        ->whereNumber('id');

    // Nhật ký đồng bộ ETL
    Route::get('/sync-logs', [VinhLongGisController::class, 'syncLogs']);
});
