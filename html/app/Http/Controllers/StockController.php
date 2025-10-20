<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stock;
use App\Models\Industry;
use App\Models\DailyPriceDetail;

class StockController extends Controller
{
    public function getStockPrice($stockId, $date)
    {
        $price = DailyPriceDetail::where('stock_id', $stockId)->where('date', $date)->get();
        if ($price->isEmpty()) {
            return response()->json(['error' => '查無此股票或該日無交易資料'], 404);
        }
        return response()->json($price);
    }

    public function getStockInfo($stockId)
    {
        $stock = Stock::with('industry')->where('id', $stockId)->get();
        if ($stock->isEmpty()) {
            return response()->json(['error' => '查無此股票資訊'], 404);
        }
        // Manually add industry_name to the stock object for easier frontend consumption
        $stock->each(function ($s) {
            $s->industry_name = $s->industry->name ?? null;
            unset($s->industry);
        });
        return response()->json($stock);
    }

    public function getStocksByIndustry($industryId)
    {
        $stocks = Stock::where('industry_id', $industryId)->get();
        if ($stocks->isEmpty()) {
            return response()->json(['error' => '該產業別無股票資料'], 404);
        }
        return response()->json($stocks);
    }

    public function getHighestPriceInRange($stockId, $startDate, $endDate)
    {
        $highestPriceData = DailyPriceDetail::where('stock_id', $stockId)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderByDesc('high_price')
            ->first();

        if (!$highestPriceData) {
            return response()->json(['highest_price' => null, 'date' => null, 'error' => '該區間無交易資料或股票代號錯誤'], 404);
        }

        return response()->json([
            'highest_price' => $highestPriceData->high_price,
            'date' => $highestPriceData->date,
        ]);
    }
}
