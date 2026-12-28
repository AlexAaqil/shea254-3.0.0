<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Modules\Product\Http\Requests\ProductRequest;
use Modules\Product\Models\Product;
use Modules\Product\Models\ProductCategory;
use Modules\Product\Models\ProductMeasurement;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = (string) $request->input('search', '');
        $filter = $request->input('filter');

        $products = Product::query()
            ->select(['id', 'title', 'slug', 'selling_price', 'discount_price', 'stock_count', 'is_visible', 'featured', 'category_id'])
            ->with(['product_category', 'product_images', 'priceTiers'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->when($filter === 'featured', fn ($query) => $query->where('featured', 1))
            ->when($filter === 'invisible', fn ($query) => $query->where('is_visible', 0))
            ->when($filter === 'out_of_stock', fn ($query) => $query->where('stock_count', 0))
            ->orderBy('title')
            ->paginate(40)
            ->withQueryString();

        $stats = Product::selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN is_visible = 0 THEN 1 ELSE 0 END) as count_invisible,
            SUM(CASE WHEN featured = 1 THEN 1 ELSE 0 END) as count_featured,
            SUM(CASE WHEN stock_count = 0 THEN 1 ELSE 0 END) as count_out_of_stock
        ')->first();

        return Inertia::render('app/products/Index', [
            'products' => $products,
            'filters' => ['search' => $search, 'filter' => $filter],
            'count_products' => (int) ($stats->total ?? 0),
            'count_invisible' => (int) ($stats->count_invisible ?? 0),
            'count_featured' => (int) ($stats->count_featured ?? 0),
            'count_out_of_stock' => (int) ($stats->count_out_of_stock ?? 0),
        ]);
    }

    public function create()
    {
        $categories = ProductCategory::orderBy('title')->get();
        $measurements = ProductMeasurement::orderBy('measurement_name')->get();

        return Inertia::render('app/products/Create', [
            'categories' => $categories,
            'measurements' => $measurements,
        ]);
    }

    public function store(ProductRequest $request)
    {
        DB::beginTransaction();

        try {
            $validated_data = $request->validated();
            unset($validated_data['images']);

            $validated_data['featured'] = $request->boolean('featured');
            $validated_data['is_visible'] = $request->boolean('is_visible', true);

            $validated_data['stock_count'] = $validated_data['stock_count'] ?? 0;
            $validated_data['safety_stock'] = $validated_data['safety_stock'] ?? 0;
            $validated_data['product_order'] = $validated_data['product_order'] ?? 200;

            $price_tiers = $validated_data['price_tiers'] ?? [];
            unset($validated_data['price_tiers']);

            $product = Product::create($validated_data);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $filename = $product->slug.'-'.Str::random(6).'.'.$image->getClientOriginalExtension();
                    $image_path = $image->storeAs('products', $filename, 'public');
                    $product->product_images()->create(['image' => $image_path]);
                }
            }

            foreach ($price_tiers as $tier) {
                if (! empty($tier['min_quantity']) && ! empty($tier['price'])) {
                    $product->priceTiers()->create([
                        'min_quantity' => $tier['min_quantity'],
                        'price' => $tier['price'],
                    ]);
                }
            }

            DB::commit();

            Inertia::flash('toast', ['type' => 'success', 'message' => 'product created successfully']);

            return redirect()->route('products.index');
        } catch (Throwable $e) {
            DB::rollback();

            report($e);

            Inertia::flash('toast', ['type' => 'error', 'message' => 'An error occured while saving the product']);

            return back()->withInput();
        }
    }

    public function edit(Product $product)
    {
        $product->load('product_images', 'priceTiers');
        $categories = ProductCategory::orderBy('title')->get();
        $measurements = ProductMeasurement::orderBy('measurement_name')->get();

        return Inertia::render('app/products/Edit', [
            'product' => $product,
            'categories' => $categories,
            'measurements' => $measurements,
        ]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        DB::beginTransaction();

        try {
            $validated_data = $request->validated();
            $price_tiers = $validated_data['price_tiers'] ?? [];
            unset($validated_data['images'], $validated_data['price_tiers']);

            $validated_data['featured'] = $request->boolean('featured');
            $validated_data['is_visible'] = $request->boolean('is_visible', true);
            $validated_data['stock_count'] = $validated_data['stock_count'] ?? 0;
            $validated_data['safety_stock'] = $validated_data['safety_stock'] ?? 0;
            $validated_data['product_order'] = $validated_data['product_order'] ?? 200;

            $product->update($validated_data);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $filename = $product->slug.'-'.Str::random(6).'.'.$image->getClientOriginalExtension();
                    $image_path = $image->storeAs('products', $filename, 'public');
                    $product->product_images()->create(['image' => $image_path]);
                }
            }

            $product->priceTiers()->delete();
            foreach ($price_tiers as $tier) {
                if (! empty($tier['min_quantity']) && ! empty($tier['price'])) {
                    $product->priceTiers()->create([
                        'min_quantity' => $tier['min_quantity'],
                        'price' => $tier['price'],
                    ]);
                }
            }

            DB::commit();

            Inertia::flash('toast', ['type' => 'success', 'message' => 'product updated successfully']);

            return redirect()->route('products.index');
        } catch (Throwable $e) {
            DB::rollback();

            report($e);

            Inertia::flash('toast', ['type' => 'error', 'message' => 'An error occured while updating the product']);

            return back()->withInput();
        }
    }

    public function destroy(Request $request, Product $product)
    {
        $product->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'product deleted successfully']);

        return redirect()->back();
    }

    public function toggleVisibility(Product $product)
    {
        $product->is_visible = ! $product->is_visible;
        $product->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'visibility updated successfully']);

        return back();
    }

    public function toggleFeatured(Product $product)
    {
        $product->featured = ! $product->featured;
        $product->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'featured status updated successfully']);

        return back();
    }
}
