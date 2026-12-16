<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'kasir'])->name('kasir.index');
Route::get('/index.html', [DashboardController::class, 'kasir']);

Route::get('/bank', [DashboardController::class, 'bank'])->name('bank.index');
Route::get('/monitoring-bank', [DashboardController::class, 'bank']);
Route::get('/monitoring-bank.html', [DashboardController::class, 'bank']);
