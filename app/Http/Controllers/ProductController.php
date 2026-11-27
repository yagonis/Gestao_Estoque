<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\SalesItems;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')->orderBy('name')->get();

        return $request->is('api/*')
            ? ProductResource::collection($products)
            : view('products.index', compact('products'));
    }

    public function store(StoreProductRequest $request)
    {
        $product = new Product;

        $this->save($product, $request->validated());

        return $request->is('api/*')
            ? (new ProductResource($product))->response()->setStatusCode(201)
            : redirect()->route('products.index')->with('success', 'Produto criado com sucesso!');
    }

    public function show(Product $product)
    {
        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $image = $product->image;
        $this->save($product, $request->validated());

        if ($image && $image !== $product->image) {
            Storage::disk('public')->delete($image);
        }

        return $request->expectsJson() || $request->is('api/*')
            ? new ProductResource($product)
            : redirect()->route('products.index')->with('success', 'Produto atualizado com sucesso!');
    }

    public function destroy(Product $product)
    {
        abort_if(
            $product->stock()->exists() || SalesItems::where('product_id', $product->id)->exists(),
            409,
            'O produto tem vendas ou movimentos registrados.',
        );

        $product->delete();

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        return response()->noContent();
    }

    public function lowStock()
    {
        return ProductResource::collection(Product::whereColumn('quantity', '<=', 'minimum_stock')->get());
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('products.create', compact('categories'));
    }

    public function image(string $filename)
    {
        $disk = Storage::disk('public');
        $path = 'products/'.$filename;

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }

    private function save(Product $product, array $data): void
    {
        $upload = $data['image'] ?? null;
        unset($data['image']);

        if ($upload) {
            $path = $upload->store('products', 'public');
            if ($path === false) {
                throw ValidationException::withMessages(['image' => 'Não foi possível salvar a imagem.']);
            }
            $data['image'] = $path;
        }

        try {
            $product->fill($data)->save();
        } catch (\Throwable $exception) {
            if ($upload) {
                Storage::disk('public')->delete($data['image']);
            }

            throw $exception;
        }
    }
}
