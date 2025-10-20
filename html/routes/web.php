<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboard Data Routes
    Route::get('/dashboard/stock-price/{stockId}/{date}', [DashboardController::class, 'getStockPrice'])->name('dashboard.stock_price');
    Route::get('/dashboard/stock-info/{stockId}', [DashboardController::class, 'getStockInfo'])->name('dashboard.stock_info');
    Route::get('/dashboard/stocks-by-industry/{industryId}', [DashboardController::class, 'getStocksByIndustry'])->name('dashboard.stocks_by_industry');
    Route::get('/dashboard/highest-price-in-range/{stockId}', [DashboardController::class, 'getHighestPriceInRange'])->name('dashboard.highest_price');
    Route::get('/dashboard/stock-price-history/{stockId}/{year}/{month}', [DashboardController::class, 'getStockPriceHistory'])->name('dashboard.stock_price_history');
    Route::get('/dashboard/query-history-details', [DashboardController::class, 'getQueryHistoryDetails'])->name('dashboard.query_history_details');
});

require __DIR__.'/auth.php';
