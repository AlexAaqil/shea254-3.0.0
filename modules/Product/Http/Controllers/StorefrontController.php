<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Product\Models\Product;
use Modules\Product\Models\ProductCategory;
use Modules\Product\Models\ProductReview;
use Modules\Sales\Models\Sale;

class StorefrontController extends Controller
{
    public function home()
    {
        $featured_products = Product::select(['id', 'title', 'slug', 'selling_price', 'discount_price', 'stock_count', 'category_id'])
            ->with(['product_category', 'product_images'])
            ->where('featured', 1)
            ->where('is_visible', 1)
            ->take(12)
            ->get();

        $latest_orders = Sale::query()
            ->select(['id', 'order_number', 'total_amount', 'amount_paid', 'created_at'])
            ->with([
                'order_delivery:id,full_name,phone_number,order_id',
                'order_items:id,title,quantity,order_id',
                'payment:id,status,order_id',
            ])
            ->whereHas('payment', function ($query) {
                $query->where('status', 'paid');
            })
            ->latest()
            ->take(10)
            ->get();

        $categories = ProductCategory::orderBy('title')
            ->take(12)
            ->get(['id', 'title', 'slug']);

        $isChristmasSeason = now()->month === 12 && now()->day >= 25;

        $heroImages = $isChristmasSeason
            ? [
                '/assets/images/x-mas1.png',
                '/assets/images/x-mas2.png',
                '/assets/images/x-mas3.png',
            ]
            : [
                '/assets/images/shea254-1.jpg',
                '/assets/images/shea254-2.png',
                '/assets/images/shea254-3.png',
                '/assets/images/shea254-4.png',
                '/assets/images/shea254-5.png',
                '/assets/images/shea254-6.jpeg',
                '/assets/images/shea254-7.jpeg',
                '/assets/images/shea254-8.jpeg',
            ];

        return Inertia::render('storefront/Home', [
            'featured_products' => $featured_products,
            'latest_orders' => $latest_orders,
            'categories' => $categories,
            'hero_images' => $heroImages,
        ]);
    }

    public function about()
    {
        return Inertia::render('storefront/About', [
            'address' => config('app.address'),
        ]);
    }

    public function contact()
    {
        return Inertia::render('storefront/Contact', [
            'phone_number' => config('app.phone_number'),
            'email' => config('app.email'),
        ]);
    }

    public function shop(Request $request)
    {
        $search = (string) $request->input('search', '');

        $categories = ProductCategory::orderBy('title')->get();

        $products = Product::query()
            ->select('id', 'title', 'slug', 'discount_price', 'selling_price', 'stock_count', 'category_id')
            ->with(['product_category', 'product_images'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->where('is_visible', true)
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('storefront/Shop', [
            'categories' => $categories,
            'products' => $products,
            'count_products' => Product::where('is_visible', true)->count(),
            'filters' => ['search' => $search],
        ]);
    }

    public function details(string $slug)
    {
        $product = Product::query()
            ->with(['product_images', 'product_category', 'priceTiers'])
            ->where('slug', $slug)
            ->firstOrFail();

        $price = $product->effective_price;

        if ($product->product_category) {
            $related_products = Product::query()
                ->select('id', 'title', 'slug', 'featured', 'is_visible', 'selling_price', 'discount_price', 'stock_count', 'category_id')
                ->with(['product_images', 'product_category:id,title,slug'])
                ->where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)
                ->where('is_visible', true)
                ->orderBy('title')
                ->limit(6)
                ->get();
        } else {
            $related_products = Product::query()
                ->select('id', 'title', 'slug', 'featured', 'is_visible', 'selling_price', 'discount_price', 'stock_count', 'category_id')
                ->with(['product_images', 'product_category:id,title,slug'])
                ->where('id', '!=', $product->id)
                ->where('is_visible', true)
                ->where('featured', true)
                ->orderBy('title')
                ->limit(6)
                ->get();
        }

        $reviews = ProductReview::with('user:id,first_name,last_name,email')
            ->where('product_id', $product->id)
            ->where('is_visible', true)
            ->orderBy('ordering')
            ->latest()
            ->take(20)
            ->get();

        return Inertia::render('storefront/ProductDetails', [
            'product' => $product,
            'related_products' => $related_products,
            'reviews' => $reviews,
            'meta' => [
                'event_id' => 'view_content_'.$product->id.'_'.time(),
                'value' => $price,
                'content_name' => $product->title,
                'content_ids' => [(string) $product->id],
            ],
        ]);
    }

    public function categorized(string $category)
    {
        $category = ProductCategory::where('slug', $category)->firstOrFail();
        $categories = ProductCategory::where('slug', '!=', $category->slug)->get();

        $products = $category->products()
            ->with(['product_category', 'product_images'])
            ->where('is_visible', true)
            ->orderBy('title')
            ->get();

        return Inertia::render('storefront/Categorized', [
            'category' => $category,
            'categories' => $categories,
            'products' => $products,
        ]);
    }

    public function reviewCreate(string $product)
    {
        $product = Product::where('slug', $product)
            ->select('id', 'title', 'slug', 'selling_price', 'discount_price', 'category_id')
            ->with('product_images', 'product_reviews')
            ->firstOrFail();

        $alreadyReviewed = auth()->check()
            && $product->product_reviews()->where('user_id', auth()->id())->exists();

        return Inertia::render('storefront/reviews/Create', [
            'product' => $product,
            'alreadyReviewed' => $alreadyReviewed,
        ]);
    }

    public function reviewStore(Request $request, string $product)
    {
        $product = Product::where('slug', $product)->firstOrFail();

        $alreadyReviewed = ProductReview::where('product_id', $product->id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if ($alreadyReviewed) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'You have already reviewed this product.']);

            return redirect()->route('shop-page');
        }

        $validated = $request->validate([
            'rating' => 'required|numeric|min:1|max:5',
            'review' => 'required|string|max:1500',
            'image' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = uniqid('review_').'.'.$file->getClientOriginalExtension();
            $file->storeAs('reviews', $filename, 'public');
            $validated['image'] = $filename;
        }

        $validated['user_id'] = $request->user()->id;
        $validated['product_id'] = $product->id;

        ProductReview::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Thank you! Your review has been submitted.']);

        return redirect()->route('shop-page');
    }
}
