<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modular API V1 Routes
| Mỗi phân hệ khai báo riêng trong thư mục routes/api/*.php
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function (): void {
    require __DIR__.'/api/auth.php';
    require __DIR__.'/api/system.php';
    require __DIR__.'/api/txng.php';
    require __DIR__.'/api/media.php';
    require __DIR__.'/api/gis_vinh_long.php';
    require __DIR__.'/api/satellite_ai.php';
    require __DIR__.'/api/geo_workbench.php';
});
