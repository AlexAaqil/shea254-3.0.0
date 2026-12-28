<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Product\Http\Requests\ProductCategoryRequest;
use Modules\Product\Models\ProductCategory;

class ProductCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = ProductCategory::query()
            ->withCount('products')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('title', 'like', '%'.$request->input('search').'%');
            })
            ->orderBy('title')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('app/product-categories/Index', [
            'categories' => $categories,
            'filters' => $request->only('search'),
            'count_categories' => ProductCategory::count(),
        ]);
    }

    public function create()
    {
        return Inertia::render('app/product-categories/Create');
    }

    public function store(ProductCategoryRequest $request)
    {
        ProductCategory::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'category added successfully']);

        return redirect()->route('product-categories.index');
    }

    public function edit(ProductCategory $product_category)
    {
        return Inertia::render('app/product-categories/Edit', [
            'product_category' => $product_category,
        ]);
    }

    public function update(ProductCategoryRequest $request, ProductCategory $product_category)
    {
        $product_category->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'category updated successfully']);

        return redirect()->route('product-categories.index');
    }

    public function destroy(Request $request, ProductCategory $product_category)
    {
        $product_category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'category deleted successfully']);

        return redirect()->back();
    }
}
