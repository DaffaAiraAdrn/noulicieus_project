<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::controller(DashboardController::class)->name('dashboard.')->group(function () {
    Route::get('/', 'overview')->name('overview');
    Route::get('/orders', 'orders')->name('orders');
    Route::get('/tables', 'tables')->name('tables');
    Route::get('/kitchen', 'kitchen')->name('kitchen');
    Route::get('/sales', 'sales')->name('sales');
    Route::get('/profit', 'profit')->name('profit');
});