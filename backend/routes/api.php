<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\SyncRecordController;
use App\Http\Controllers\SupportMessageController;
use App\Http\Controllers\PaymentController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Legacy route (will be deprecated or removed by frontend)
Route::post('/sync/{client_user_id}', [SyncController::class, 'sync']);
Route::get('/sync/{client_user_id}', [SyncController::class, 'fetch']);

Route::middleware('throttle:10,1')->group(function () {
    Route::get('/sync_records/{cloud_id}', [SyncRecordController::class, 'pull']);
    Route::post('/sync_records/{cloud_id}', [SyncRecordController::class, 'push']);
    Route::post('/sync_records/{cloud_id}/delete_range', [SyncRecordController::class, 'deleteRange']);
    Route::post('/sync_records/{cloud_id}/clear_all', [SyncRecordController::class, 'clearAll']);
});
// Поддержка
Route::post('/support/messages', [SupportMessageController::class, 'fetch']);
Route::post('/support/unread', [SupportMessageController::class, 'unread']);
Route::post('/support/send', [SupportMessageController::class, 'store']);

// Pages (CMS)
Route::get('/pages/{slug}', [\App\Http\Controllers\PageController::class, 'show']);

// Оплата (Monobank)
Route::post('/payment/create', [PaymentController::class, 'createInvoice']);
Route::post('/payment/webhook', [PaymentController::class, 'webhook']);
Route::get('/plans', [PaymentController::class, 'plans']);

