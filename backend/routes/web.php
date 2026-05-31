<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSupportController;

Route::get('/', function () {
    return redirect('https://www.heart-diary.top/', 301);
});

Route::middleware('auth.basic')->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index']);
    Route::post('/accounts/bulk', [AdminController::class, 'bulkUpdateRoles']);
    Route::post('/accounts/{id}', [AdminController::class, 'updateRole']);

    Route::get('/roles', [AdminController::class, 'roles']);
    Route::post('/roles', [AdminController::class, 'storeRole']);
    Route::post('/roles/{id}', [AdminController::class, 'updateRolePlan']);
    Route::post('/roles/{id}/delete', [AdminController::class, 'destroyRole']);

    Route::get('/support', [AdminSupportController::class, 'index']);
    Route::get('/support/{id}', [AdminSupportController::class, 'show']);
    Route::post('/support/{id}', [AdminSupportController::class, 'reply']);
    Route::post('/support/{id}/close', [AdminSupportController::class, 'close']);

    Route::resource('pages', App\Http\Controllers\AdminPageController::class)->except(['show']);
});
