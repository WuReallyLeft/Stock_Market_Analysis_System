<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StockController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/stock-price/{stockId}/{date}', [StockController::class, 'getStockPrice']);
Route::get('/stock-info/{stockId}', [StockController::class, 'getStockInfo']);
Route::get('/stocks-by-industry/{industryId}', [StockController::class, 'getStocksByIndustry']);
Route::get('/highest-price-in-range/{stockId}/{startDate}/{endDate}', [StockController::class, 'getHighestPriceInRange']);
