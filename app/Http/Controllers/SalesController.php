<?php

namespace App\Http\Controllers;

use App\Models\MonthlySales;
use Illuminate\Http\Request;
use App\Models\Order;

class SalesController extends Controller
{
    public function index()
    {
        $sales = MonthlySales::orderBy('month_year', 'desc')->get();
        return response()->json(['data' => $sales], 200);
    }

    public function currentMonth()
    {
        $currentMonth = now()->format('Y-m');
        $sales = MonthlySales::where('month_year', $currentMonth)->first() ?? ['month_year' => $currentMonth, 'total_sales' => 0.00];
        return response()->json(['data' => $sales], 200);
    }

    public function updateMonthlySales()
    {
        $currentMonth = now()->format('Y-m');
        $totalSales = Order::where('status', 'completed')
            ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$currentMonth])
            ->sum('total_price');

        MonthlySales::updateOrCreate(
            ['month_year' => $currentMonth],
            ['total_sales' => $totalSales]
        );

        return response()->json(['message' => 'Monthly sales updated', 'data' => ['month_year' => $currentMonth, 'total_sales' => $totalSales]], 200);
    }
}
