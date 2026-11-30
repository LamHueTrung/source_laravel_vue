<?php

use App\Http\Controllers\Api\V1\TxngSyncHubController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

// Callback công khai từ M-VAN (xác thực Basic Auth nội bộ)
Route::post('/txng/callback', [TxngSyncHubController::class, 'callback'])
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->middleware('throttle:60,1');

Route::middleware(['auth:sanctum', 'session.timeout'])->prefix('txng')->group(function (): void {
    Route::get('/overview', [TxngSyncHubController::class, 'overview'])
        ->middleware('permission:dashboard.view|txng.view');
    Route::post('/circuit-reset', [TxngSyncHubController::class, 'resetCircuit'])
        ->middleware('permission:txng.manage|txng.sync');

    // Kết nối M-VAN
    Route::get('/connections', [TxngSyncHubController::class, 'listConnections'])
        ->middleware('permission:txng_connections.view|txng.view');
    Route::post('/connections', [TxngSyncHubController::class, 'storeConnection'])
        ->middleware('permission:txng_connections.create|txng.manage');
    Route::put('/connections/{connection}', [TxngSyncHubController::class, 'updateConnection'])
        ->middleware('permission:txng_connections.update|txng.manage');
    Route::post('/connections/{connection}/keygen', [TxngSyncHubController::class, 'generateKey'])
        ->middleware('permission:txng_connections.update|txng.manage');
    Route::post('/connections/{connection}/ping', [TxngSyncHubController::class, 'pingConnection'])
        ->middleware('permission:txng_connections.view|txng.view');

    // Nguồn dữ liệu
    Route::get('/data-sources', [TxngSyncHubController::class, 'listDataSources'])
        ->middleware('permission:txng_data_sources.view|txng.view');
    Route::post('/data-sources', [TxngSyncHubController::class, 'storeDataSource'])
        ->middleware('permission:txng_data_sources.create|txng.manage');
    Route::put('/data-sources/{dataSource}', [TxngSyncHubController::class, 'updateDataSource'])
        ->middleware('permission:txng_data_sources.update|txng.manage');
    Route::delete('/data-sources/{dataSource}', [TxngSyncHubController::class, 'deleteDataSource'])
        ->middleware('permission:txng_data_sources.delete|txng.manage');
    Route::post('/data-sources/{dataSource}/test', [TxngSyncHubController::class, 'testDataSource'])
        ->middleware('permission:txng_data_sources.view|txng.view');

    // Loại thông điệp & Mẫu XML
    Route::get('/message-templates', [TxngSyncHubController::class, 'listTemplates'])
        ->middleware('permission:txng_templates.view|txng.view');
    Route::post('/message-templates', [TxngSyncHubController::class, 'storeTemplate'])
        ->middleware('permission:txng_templates.create|txng.manage');
    Route::put('/message-templates/{template}', [TxngSyncHubController::class, 'updateTemplate'])
        ->middleware('permission:txng_templates.update|txng.manage');
    Route::delete('/message-templates/{template}', [TxngSyncHubController::class, 'deleteTemplate'])
        ->middleware('permission:txng_templates.delete|txng.manage');

    // Mapping Profiles + Dry-run + Sync
    Route::get('/mapping-profiles', [TxngSyncHubController::class, 'listMappings'])
        ->middleware('permission:txng_mappings.view|txng.view');
    Route::post('/mapping-profiles', [TxngSyncHubController::class, 'storeMapping'])
        ->middleware('permission:txng_mappings.create|txng.manage');
    Route::put('/mapping-profiles/{mappingProfile}', [TxngSyncHubController::class, 'updateMapping'])
        ->middleware('permission:txng_mappings.update|txng.manage');
    Route::post('/mapping-profiles/{mappingProfile}/dry-run', [TxngSyncHubController::class, 'dryRun'])
        ->middleware('permission:txng_mappings.view|txng.view');
    Route::post('/mapping-profiles/{mappingProfile}/sync', [TxngSyncHubController::class, 'triggerSync'])
        ->middleware('permission:txng_mappings.sync|txng.sync');

    // Từ điển danh mục
    Route::get('/dictionaries', [TxngSyncHubController::class, 'listDictionaries'])
        ->middleware('permission:txng_dictionaries.view|txng.view');
    Route::post('/dictionaries', [TxngSyncHubController::class, 'storeDictionary'])
        ->middleware('permission:txng_dictionaries.create|txng.manage');
    Route::delete('/dictionaries/{dictionary}', [TxngSyncHubController::class, 'deleteDictionary'])
        ->middleware('permission:txng_dictionaries.delete|txng.manage');

    // Giám sát & Lịch sử thông điệp
    Route::get('/messages', [TxngSyncHubController::class, 'listMessages'])
        ->middleware('permission:txng.view');
});
