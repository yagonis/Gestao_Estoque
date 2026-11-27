<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sales;
use App\Models\Stock;

class DashboardController extends Controller
{
    public function summary()
    {
        return response()->json($this->counts());
    }

    public function index()
    {
        $sales = Sales::with('user')->latest()->limit(50)->get();
        $stocks = Stock::with(['user', 'product'])->latest()->limit(50)->get();
        $counts = $this->counts();

        return view('dashboard.index', compact('sales', 'stocks', 'counts'));
    }

    private function counts(): array
    {
        return [
            'total_products' => Product::count(),
            'out_of_stock' => Product::where('quantity', 0)->count(),
            'low_stock' => Product::whereColumn('quantity', '<=', 'minimum_stock')->count(),
        ];
    }
}
