<?php

use Illuminate\Support\Facades\Route;

// SPA Catch-all route (toàn bộ API v1 đã tách chuẩn sang routes/api.php)
Route::get('/{any?}', fn () => view('app'))->where('any', '^(?!api|up).*$');
