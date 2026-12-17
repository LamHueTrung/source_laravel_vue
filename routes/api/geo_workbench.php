<?php

use App\Http\Controllers\Api\V1\GeoWorkbenchController;
use Illuminate\Support\Facades\Route;

Route::prefix('geo-workbench')->group(function () {
    Route::get('/presets', [GeoWorkbenchController::class, 'presets']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/projects', [GeoWorkbenchController::class, 'index']);
        Route::post('/projects', [GeoWorkbenchController::class, 'store']);
        Route::get('/projects/{id}', [GeoWorkbenchController::class, 'show']);
        Route::put('/projects/{id}', [GeoWorkbenchController::class, 'update']);
        Route::delete('/projects/{id}', [GeoWorkbenchController::class, 'destroy']);

        Route::post('/projects/{id}/upload', [GeoWorkbenchController::class, 'upload']);
        Route::post('/projects/{id}/run', [GeoWorkbenchController::class, 'run']);
        Route::get('/projects/{id}/status', [GeoWorkbenchController::class, 'status']);
        Route::get('/projects/{id}/export', [GeoWorkbenchController::class, 'export']);

        Route::post('/layers/{layerId}/features', [GeoWorkbenchController::class, 'storeFeature']);
        Route::put('/features/{featureId}', [GeoWorkbenchController::class, 'updateFeature']);
        Route::delete('/features/{featureId}', [GeoWorkbenchController::class, 'destroyFeature']);
    });
});
