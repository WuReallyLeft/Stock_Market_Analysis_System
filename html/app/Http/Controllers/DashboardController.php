<?php

namespace App\Http\Controllers;

use App\Models\DailyPriceDetail;
use App\Models\Industry;
use App\Models\LoginLog;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    /**
     * Display the dashboard.
     */
    public function index()
    {
        $loginLogs = LoginLog::where('user_id', Auth::id())
            ->orWhere('email_attempt', Auth::user()->email)
            ->latest()
            ->take(5)
            ->get();

        $industries = Industry::orderBy('name')->get();

        return view('dashboard', [
            'loginLogs' => $loginLogs,
            'industries' => $industries,
        ]);
    }

    public function getQueryHistoryDetails()
    {
        $queryLogs = DB::table('stock_query_logs')
            ->join('stocks', 'stock_query_logs.stock_id', '=', 'stocks.id')
            ->select('stock_query_logs.stock_id', 'stock_query_logs.date', 'stocks.name as stock_name')
            ->take(5)
            ->get();

        $detailedLogs = $queryLogs->map(function ($log) {
            $details = DailyPriceDetail::where('stock_id', $log->stock_id)
                ->where('date', $log->date)
                ->first();
            $log->details = $details;
            return $log;
        });

        return response()->json($detailedLogs);
    }

    /**
     * Get stock price for a specific date.
     */
    public function getStockPrice($stockId, $date)
    {
        $price = DailyPriceDetail::where('stock_id', $stockId)
            ->where('date', $date)
            ->first();

        if (!$price) {
            return response()->json(['error' => '找不到該股票或該日期的價格資料。'], 404);
        }

        // Log the query without timestamps
        DB::table('stock_query_logs')->upsert(
            ['stock_id' => $stockId, 'date' => $date],
            ['stock_id', 'date']
        );

        return response()->json($price);
    }

    /**
     * Get basic information for a stock.
     */
    public function getStockInfo($stockId)
    {
        $stock = Stock::with('industry')->find($stockId);

        if (!$stock) {
            return response()->json(['error' => '找不到該股票的資料。'], 404);
        }

        return response()->json($stock);
    }

    /**
     * Get all stocks for a given industry.
     */
    public function getStocksByIndustry($industryId)
    {
        $stocks = Stock::where('industry_id', $industryId)
            ->orderBy('id')
            ->get();

        return response()->json($stocks);
    }

    /**
     * Get the highest price for a stock within a date range.
     */
    public function getHighestPriceInRange(Request $request, $stockId)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $highestPriceData = DailyPriceDetail::where('stock_id', $stockId)
            ->whereBetween('date', [$validated['start_date'], $validated['end_date']])
            ->orderBy('high_price', 'desc')
            ->first();

        if (!$highestPriceData || !is_numeric($highestPriceData->high_price)) {
            return response()->json(['error' => '在指定的時間範圍內找不到有效的價格資料。'], 404);
        }

        // Log the query without timestamps
        DB::table('stock_query_logs')->upsert(
            ['stock_id' => $stockId, 'date' => $validated['end_date']],
            ['stock_id', 'date']
        );

        return response()->json([
            'stock_id' => $stockId,
            'highest_price' => $highestPriceData->high_price,
            'date' => $highestPriceData->date,
        ]);
    }

    /**
     * Get stock price history for chart visualization.
     */
    public function getStockPriceHistory(Request $request, $stockId, $year, $month)
    {
        try {
            $validated = validator(compact('year', 'month'), [
                'year' => 'required|integer|min:1990|max:2030',
                'month' => 'required|integer|min:1|max:12',
            ])->validate();

            $year = (int) $validated['year'];
            $month = (int) $validated['month'];
    
            $startDate = now()->year($year)->month($month)->startOfMonth();
            $endDate = now()->year($year)->month($month)->endOfMonth();
    
            $history = DailyPriceDetail::where('stock_id', $stockId)
                ->whereBetween('date', [$startDate, $endDate])
                ->orderBy('date', 'asc')
                ->get(['date', 'open_price', 'high_price', 'low_price', 'close_price', 'volume']);
    
            if ($history->isNotEmpty()) {
                // Log the query without timestamps
                DB::table('stock_query_logs')->upsert(
                    ['stock_id' => $stockId, 'date' => now()->toDateString()],
                    ['stock_id', 'date']
                );
            }
    
            return response()->json($history);
        } catch (\Exception $e) {
            Log::error('Chart data fetching failed: ' . $e->getMessage());
            return response()->json(['error' => '伺服器內部錯誤，無法獲取圖表資料。'], 500);
        }
    }
}