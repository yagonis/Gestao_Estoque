<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSalesRequest;
use App\Http\Resources\SalesResource;
use App\Models\Product;
use App\Models\Sales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        if ($request->is('api/*')) {
            return SalesResource::collection(Sales::with('items')->latest()->get());
        }

        $products = Product::with('category')->orderBy('name')->get();

        return view('sales.index', compact('products'));
    }

    public function store(StoreSalesRequest $request)
    {
        $items = collect($request->validated()['items'])->sortBy('product_id');
        $sale = DB::transaction(function () use ($items, $request) {
            $sale = Sales::create([
                'user_id' => $request->user()->id,
                'total_price' => 0,
                'sale_date' => now(),
                'status' => 'completed',
            ]);

            $total = 0;

            foreach ($items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                $quantity = $item['quantity'];

                if ($product->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Estoque insuficiente para {$product->name}.",
                    ]);
                }

                $subtotal = (int) str_replace('.', '', $product->price) * $quantity;
                $total += $subtotal;

                if ($total > 9999999999) {
                    throw ValidationException::withMessages(['items' => 'O valor total excede o limite da venda.']);
                }

                $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'subtotal' => $this->decimal($subtotal),
                ]);

                $product->decrement('quantity', $quantity);
            }

            $sale->update(['total_price' => $this->decimal($total)]);

            return $sale;
        }, attempts: 3);

        return $request->is('api/*')
            ? (new SalesResource($sale->load('items')))->response()->setStatusCode(201)
            : redirect()->route('sales.index')->with('success', 'Venda registrada com sucesso!');
    }

    public function show(Sales $sale)
    {
        return new SalesResource($sale->load('items'));
    }

    public function destroy(Sales $sale)
    {
        DB::transaction(function () use ($sale) {
            $sale = Sales::lockForUpdate()->findOrFail($sale->id);

            if ($sale->status === 'completed') {
                foreach ($sale->items()->orderBy('product_id')->get() as $item) {
                    Product::whereKey($item->product_id)->increment('quantity', $item->quantity);
                }
            }

            $sale->update(['status' => 'canceled']);
        }, attempts: 3);

        return response()->noContent();
    }

    private function decimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
