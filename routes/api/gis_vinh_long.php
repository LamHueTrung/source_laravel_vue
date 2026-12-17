<?php

use App\Http\Controllers\Api\VinhLongGisController;
use Illuminate\Support\Facades\Route;

Route::prefix('gis-vinh-long')->group(function (): void {
    // Proxy + Cache Raster Tiles từ quyhoachvietnam.com.vn (Quy hoạch chung & Vệ tinh Himawari)
    Route::get('/quyhoach-vn/{z}/{x}/{y}.png', [VinhLongGisController::class, 'quyHoachVnTile'])
        ->whereNumber(['z', 'x', 'y']);
    Route::get('/himawari/{z}/{x}/{y}.jpg', [VinhLongGisController::class, 'himawariTile'])
        ->whereNumber(['z', 'x', 'y']);

    // Raster Tiles PNG 256x256 cho cả 5 lớp (hiển thị rõ ở mọi mức zoom)
    Route::get('/tiles/{layer}/{z}/{x}/{y}.png', [VinhLongGisController::class, 'tilePng'])
        ->whereNumber(['z', 'x', 'y']);

    // Xóa cache tile sau khi nạp ETL mới
    Route::post('/tiles/clear-cache', [VinhLongGisController::class, 'clearTileCache']);

    // Tra cứu đối tượng khi click bản đồ (Popup)
    Route::get('/identify', [VinhLongGisController::class, 'identify']);

    // PostGIS Vector Tiles (.pbf) (giữ tương thích ngược)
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
