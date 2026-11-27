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

        $products = $request->user()->isAdmin() ? Product::orderBy('name')->get() : collect();
        $stocks = Stock::with(['product', 'user'])->latest()->limit(50)->get();

        return view('stock.index', compact('stocks', 'products'));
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
