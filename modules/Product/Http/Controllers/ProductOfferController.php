<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\Product\Models\Product;

class ProductOfferController extends Controller
{
    public function index()
    {
        $products = Product::query()
            ->select(['id', 'title', 'buying_price', 'selling_price', 'discount_price'])
            ->orderBy('title')
            ->get();

        $discounts = [];

        foreach ($products as $product) {
            $discounts[$product->id] = ($product->discount_price > 0 && $product->discount_price < $product->selling_price)
                ? $product->discount_price
                : $product->selling_price;
        }

        return Inertia::render('app/offers/Index', [
            'products' => $products,
            'discounts' => $discounts,
            'count_products' => $products->count(),
        ]);
    }

    public function saveDiscounts(Request $request)
    {
        $validated = $request->validate([
            'discounts' => ['required', 'array'],
            'discounts.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['discounts'] as $productId => $discountPrice) {
                $product = Product::find($productId);

                if ($product) {
                    $finalDiscountPrice = (empty($discountPrice) || ! is_numeric($discountPrice))
                        ? $product->selling_price
                        : (float) $discountPrice;

                    $finalDiscountPrice = min($finalDiscountPrice, $product->selling_price);

                    $product->update(['discount_price' => $finalDiscountPrice]);
                }
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Discount prices updated successfully']);

        return redirect()->route('product-offers.index');
    }

    public function removeAllDiscounts()
    {
        DB::transaction(function () {
            Product::query()->update(['discount_price' => DB::raw('selling_price')]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'All discounts removed successfully']);

        return redirect()->route('product-offers.index');
    }
}
