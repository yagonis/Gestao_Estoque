<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Listagem de categorias
     */
    public function index(Request $request)
    {
        $categories = Category::withCount('products')->orderBy('name')->get();
        if ($request->is('api/*')) {
            return CategoryResource::collection($categories);
        }

        return view('categories.index', compact('categories'));
    }

    /**
     * Criação de categoria
     */
    public function store(StoreCategoryRequest $request)
    {
        $validatedData = $request->validated();

        $category = Category::create($validatedData);

        if ($request->is('api/*')) {
            return (new CategoryResource($category))->response()->setStatusCode(201);
        }

        return redirect()->route('categories.index')->with('success', 'Categoria criada com sucesso!');
    }

    /**
     * Listar categoria específica
     */
    public function show(Category $category)
    {

        return new CategoryResource($category);
    }

    /**
     * Atualizar categoria
     */
    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $validatedData = $request->validated();
        $category->update($validatedData);

        return response()->json($category);
    }

    /**
     * Deletar categoria
     */
    public function destroy(Category $category)
    {
        abort_if($category->products()->exists(), 409, 'A categoria tem produtos cadastrados.');
        $category->delete();

        return response()->json(null, 204);
    }

    public function create()
    {
        return redirect()->route('categories.index', ['create' => 1]);
    }
}
