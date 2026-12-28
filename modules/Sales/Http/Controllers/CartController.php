<?php

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Product\Models\Product;
use Modules\Sales\Services\CartService;

class CartController extends Controller
{
    public function index(CartService $cart)
    {
        $items = $cart->getItems()->values()->map(function ($item) {
            return [
                'product_id' => $item->product->id,
                'title' => $item->product->title,
                'slug' => $item->product->slug,
                'image_url' => $item->product->image_url,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'subtotal' => $item->subtotal,
                'stock_count' => $item->product->stock_count,
            ];
        });

        return Inertia::render('storefront/Cart', [
            'cart_items' => $items,
            'cart_subtotal' => $cart->getSubtotal(),
            'cart_count' => $cart->count(),
        ]);
    }

    public function add(Request $request, CartService $cart)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $product = Product::find($validated['product_id']);

        if (! $product || ! $product->is_visible) {
            flash_toast('Product not found', 'error');

            return back();
        }

        $quantity = (int) ($validated['quantity'] ?? 1);
        $cart->add($product->id, $quantity);

        flash_toast('Added to cart', 'success');

        return back();
    }

    public function update(Request $request, CartService $cart)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart->update((int) $validated['product_id'], (int) $validated['quantity']);

        return back();
    }

    public function remove(Request $request, CartService $cart)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $cart->remove((int) $validated['product_id']);

        flash_toast('Item removed from cart', 'success');

        return back();
    }

    public function clear(CartService $cart)
    {
        $cart->clear();

        return back();
    }
}
