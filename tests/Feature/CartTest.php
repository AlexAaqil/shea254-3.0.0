<?php

use Illuminate\Support\Facades\Session;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Product\Models\ProductPriceTier;

test('cart page renders an empty cart by default', function () {
    $this->get(route('cart-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/Cart')
            ->where('cart_items', [])
            ->where('cart_subtotal', 0)
            ->where('cart_count', 0));
});

test('customers can add, update, remove and clear cart items', function () {
    $product = makeProduct(['selling_price' => 1000]);

    $this->from(route('cart-page'))
        ->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])
        ->assertRedirect(route('cart-page'))
        ->assertSessionHas('cart', [$product->id => 2]);

    $this->post(route('cart.add'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertSessionHas('cart', [$product->id => 3]);

    $this->from(route('cart-page'))
        ->patch(route('cart.update'), [
            'product_id' => $product->id,
            'quantity' => 5,
        ])
        ->assertRedirect(route('cart-page'))
        ->assertSessionHas('cart', [$product->id => 5]);

    $this->from(route('cart-page'))
        ->delete(route('cart.remove'), [
            'product_id' => $product->id,
        ])
        ->assertRedirect(route('cart-page'))
        ->assertSessionHas('cart', []);

    $this->withSession(['cart' => [$product->id => 2]])
        ->delete(route('cart.clear'))
        ->assertSessionMissing('cart');
});

test('cart displays effective quantity tier pricing and subtotal', function () {
    $product = makeProduct([
        'selling_price' => 1000,
        'discount_price' => 0,
    ]);

    ProductPriceTier::create([
        'product_id' => $product->id,
        'min_quantity' => 5,
        'price' => 800,
    ]);

    $this->withSession(['cart' => [$product->id => 5]])
        ->get(route('cart-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/Cart')
            ->where('cart_count', 5)
            ->where('cart_subtotal', 4000)
            ->where('cart_items.0.product_id', $product->id)
            ->where('cart_items.0.quantity', 5)
            ->where('cart_items.0.unit_price', 800)
            ->where('cart_items.0.subtotal', 4000));
});

test('cart uses the discount price for quantities below the tier threshold', function () {
    $product = makeProduct([
        'selling_price' => 1000,
        'discount_price' => 750,
    ]);

    ProductPriceTier::create([
        'product_id' => $product->id,
        'min_quantity' => 5,
        'price' => 900,
    ]);

    $this->withSession(['cart' => [$product->id => 2]])
        ->get(route('cart-page'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart_items.0.unit_price', 750)
            ->where('cart_items.0.subtotal', 1500)
            ->where('cart_subtotal', 1500));
});

test('hidden products cannot be added to the cart', function () {
    $product = makeProduct(['is_visible' => false]);

    $this->from(route('shop-page'))
        ->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])
        ->assertRedirect(route('shop-page'))
        ->assertSessionMissing('cart');
});

test('deleted products are removed from the session cart', function () {
    $this->withSession(['cart' => [999999 => 2]])
        ->get(route('cart-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart_items', [])
            ->where('cart_count', 0))
        ->assertSessionHas('cart', []);

    expect(Session::get('cart'))->toBe([]);
});

test('cart add and update endpoints validate input', function () {
    $this->from(route('shop-page'))
        ->post(route('cart.add'), [])
        ->assertSessionHasErrors(['product_id']);

    $this->from(route('shop-page'))
        ->post(route('cart.add'), [
            'product_id' => 999999,
            'quantity' => 1,
        ])
        ->assertSessionHasErrors(['product_id']);

    $product = makeProduct();

    $this->from(route('cart-page'))
        ->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 0,
        ])
        ->assertSessionHasErrors(['quantity']);

    $this->from(route('cart-page'))
        ->patch(route('cart.update'), [])
        ->assertSessionHasErrors(['product_id', 'quantity']);

    $this->from(route('cart-page'))
        ->delete(route('cart.remove'), [])
        ->assertSessionHasErrors(['product_id']);
});

test('cart count and per-product quantities are shared with inertia pages', function () {
    $product = makeProduct();
    $otherProduct = makeProduct();

    $this->withSession([
        'cart' => [
            $product->id => 3,
            $otherProduct->id => 2,
        ],
    ])
        ->get(route('shop-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart_count', 5)
            ->where('cart_quantities.'.$product->id, 3)
            ->where('cart_quantities.'.$otherProduct->id, 2));
});
