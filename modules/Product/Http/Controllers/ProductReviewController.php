<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Product\Models\ProductReview;

class ProductReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = ProductReview::query()
            ->with('user', 'product:id,title,slug')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('email', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('app/product-reviews/Index', [
            'reviews' => $reviews,
            'filters' => $request->only('search'),
            'count_reviews' => ProductReview::count(),
        ]);
    }

    public function edit(ProductReview $product_review)
    {
        $product_review->load('product', 'user');

        return Inertia::render('app/product-reviews/Edit', [
            'product_review' => $product_review,
        ]);
    }

    public function update(Request $request, ProductReview $product_review)
    {
        $validated = $request->validate([
            'ordering' => 'required|numeric|min:0',
        ]);

        $product_review->fill($validated);
        $product_review->is_visible = $request->boolean('is_visible');
        $product_review->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Review updated successfully.']);

        return redirect()->route('product-reviews.index');
    }

    public function destroy(Request $request, ProductReview $product_review)
    {
        $product_review->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'review deleted successfully']);

        return redirect()->back();
    }

    public function usersIndex(Request $request)
    {
        $reviews = ProductReview::with('product:id,title,slug')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return Inertia::render('account/Reviews', [
            'reviews' => $reviews,
            'count_reviews' => $reviews->count(),
        ]);
    }
}
