<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockRequest;
use App\Http\Resources\StockResource;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    public function index(Request $request)
    {
        if ($request->is('api/*')) {
            return StockResource::collection(Stock::latest()->get());
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:entry,exit'],
        ]);
        $search = trim($filters['search'] ?? '');
        $type = $filters['type'] ?? '';
        $selectedProduct = $request->user()->isAdmin() && $request->old('product_id')
            ? Product::with('category')->find($request->old('product_id'))
            : null;
        $stocks = Stock::with(['product', 'user'])
            ->when($search !== '', fn ($query) => $query->whereHas('product', fn ($products) => $products
                ->where(fn ($match) => $match->where('name', 'like', '%'.$search.'%')->orWhere('barcode', 'like', '%'.$search.'%'))))
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->latest()->orderByDesc('id')->paginate(10)->withQueryString();

        return view('stock.index', compact('stocks', 'selectedProduct', 'search', 'type'));
    }

    public function searchProducts(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($data['q'] ?? '');

        if ($term === '') {
            return response()->json(['data' => [], 'has_more' => false]);
        }

        $products = Product::with('category:id,name')
            ->where(fn ($query) => $query->where('name', 'like', '%'.$term.'%')->orWhere('barcode', 'like', '%'.$term.'%'))
            ->orderBy('name')->orderBy('id')->limit(9)
            ->get(['id', 'name', 'barcode', 'quantity', 'category_id']);

        return response()->json([
            'data' => $products->take(8)->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'quantity' => $product->quantity,
                'category' => $product->category?->name,
            ])->values(),
            'has_more' => $products->count() > 8,
        ]);
    }

    public function store(StoreStockRequest $request)
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $movement = DB::transaction(function () use ($data) {
            $product = Product::lockForUpdate()->findOrFail($data['product_id']);

            if ($data['type'] === 'entry') {
                $product->increment('quantity', $data['quantity']);
            } else {
                if ($product->quantity < $data['quantity']) {
                    throw ValidationException::withMessages(['quantity' => 'Estoque insuficiente para esta saída.']);
                }

                $product->decrement('quantity', $data['quantity']);
            }

            return Stock::create($data);
        });

        return $request->is('api/*')
            ? (new StockResource($movement))->response()->setStatusCode(201)
            : redirect()->route('stock.index')->with('success', 'Movimento de estoque registrado com sucesso!');
    }
}
