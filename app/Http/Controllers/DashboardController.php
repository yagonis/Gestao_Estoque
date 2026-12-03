<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sales;
use App\Models\SalesItems;
use App\Models\Stock;

class DashboardController extends Controller
{
    public function summary()
    {
        return response()->json($this->counts());
    }

    public function index()
    {
        $counts = $this->counts();
        $start = today()->subDays(6);
        $end = today()->endOfDay();
        $dailySales = Sales::where('status', 'completed')->whereBetween('sale_date', [$start, $end])
            ->selectRaw('DATE(sale_date) as day, SUM(total_price) as revenue, COUNT(*) as orders')
            ->groupByRaw('DATE(sale_date)')->get()->keyBy('day');
        $salesChart = collect(range(0, 6))->map(function ($offset) use ($start, $dailySales) {
            $date = $start->copy()->addDays($offset);
            $day = $dailySales->get($date->toDateString());

            return ['label' => $date->format('d/m'), 'revenue' => (float) ($day?->revenue ?? 0), 'orders' => (int) ($day?->orders ?? 0)];
        });
        $revenue = $salesChart->sum('revenue');
        $orders = $salesChart->sum('orders');
        $units = (int) Product::sum('quantity');
        $stockHealth = [
            'healthy' => $counts['total_products'] - $counts['low_stock'],
            'low' => $counts['low_stock'] - $counts['out_of_stock'],
            'empty' => $counts['out_of_stock'],
        ];
        $topProducts = SalesItems::join('sales', 'sales.id', '=', 'sales_items.sale_id')
            ->join('products', 'products.id', '=', 'sales_items.product_id')
            ->where('sales.status', 'completed')->whereBetween('sales.sale_date', [$start, $end])
            ->selectRaw('products.id, products.name, SUM(sales_items.quantity) as units')
            ->groupBy('products.id', 'products.name')->orderByDesc('units')->orderBy('products.name')->limit(5)->get();
        $restock = Product::with('category')->whereColumn('quantity', '<=', 'minimum_stock')
            ->orderBy('quantity')->orderBy('name')->limit(5)->get();
        $sales = Sales::with('user')->latest()->limit(5)->get();
        $stocks = Stock::with(['user', 'product'])->latest()->limit(5)->get();

        return view('dashboard.index', compact('counts', 'salesChart', 'revenue', 'orders', 'units', 'stockHealth', 'topProducts', 'restock', 'sales', 'stocks'));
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
