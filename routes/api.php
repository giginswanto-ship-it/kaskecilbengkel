<?php

use App\Http\Controllers\Api\KasApiController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [KasApiController::class, 'health']);

Route::get('/database', [KasApiController::class, 'exportDatabase']);
Route::post('/database', [KasApiController::class, 'restoreDatabase']);

Route::get('/records', [KasApiController::class, 'listRecords']);
Route::post('/records', [KasApiController::class, 'saveRecord']);
Route::patch('/records/{id}/real-masuk', [KasApiController::class, 'updateRealMasuk']);
Route::delete('/records/{id}', [KasApiController::class, 'deleteRecord']);
Route::delete('/records', [KasApiController::class, 'clearRecords']);

Route::get('/bank', [KasApiController::class, 'listBank']);
Route::post('/bank', [KasApiController::class, 'saveBank']);
Route::delete('/bank/{id}', [KasApiController::class, 'deleteBank']);

Route::post('/settings', [KasApiController::class, 'saveAppSettings']);
Route::get('/sql', [KasApiController::class, 'downloadSql']);
