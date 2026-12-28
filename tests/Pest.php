<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Delivery\Models\DeliveryArea;
use Modules\Delivery\Models\DeliveryLocation;
use Modules\Payment\Models\Payment;
use Modules\Product\Models\Product;
use Modules\Product\Models\ProductCategory;
use Modules\Sales\Models\OrderDelivery;
use Modules\Sales\Models\OrderItem;
use Modules\Sales\Models\Sale;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

function adminUser(array $attributes = []): User
{
    return User::factory()->superAdmin()->create($attributes);
}

function makeProduct(array $overrides = []): Product
{
    return Product::create(array_merge([
        'title' => 'Test Product '.uniqid(),
        'selling_price' => 2000,
        'buying_price' => 1200,
        'discount_price' => 0,
        'stock_count' => 20,
        'is_visible' => true,
        'featured' => false,
        'description' => 'A test product',
    ], $overrides));
}

function makeCategory(string $title = 'Shea Butter'): ProductCategory
{
    return ProductCategory::create(['title' => $title, 'slug' => Str::slug($title)]);
}

function makeLocation(string $name = 'Nairobi'): DeliveryLocation
{
    return DeliveryLocation::create(['location_name' => $name]);
}

function makeArea(DeliveryLocation $location, string $name = 'Westlands', float $price = 200): DeliveryArea
{
    return DeliveryArea::create([
        'delivery_location_id' => $location->id,
        'area_name' => $name,
        'price' => $price,
    ]);
}

function makeOrder(array $overrides = []): Sale
{
    return Sale::create(array_merge([
        'order_number' => 'ord_'.Str::upper(Str::random(6)).'_'.now()->format('dmy'),
        'order_type' => 1,
        'discount_code' => null,
        'discount' => 0,
        'total_amount' => 2000,
        'amount_paid' => 0,
        'payment_method' => 'mpesa',
        'status' => 'payment_pending',
        'user_id' => null,
    ], $overrides));
}

function makeOrderDelivery(Sale $order, array $overrides = []): OrderDelivery
{
    return OrderDelivery::create(array_merge([
        'order_id' => $order->id,
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone_number' => '254712345678',
        'address' => 'Shop',
        'additional_information' => null,
        'location' => 'Shop',
        'area' => 'Shop',
        'shipping_cost' => 0,
    ], $overrides));
}

function makeOrderItem(Sale $order, Product $product, int $quantity = 1, array $overrides = []): OrderItem
{
    return OrderItem::create(array_merge([
        'product_id' => $product->id,
        'title' => $product->title,
        'quantity' => $quantity,
        'buying_price' => $product->buying_price,
        'selling_price' => $product->effective_price,
        'order_id' => $order->id,
    ], $overrides));
}

function makePayment(Sale $order, array $overrides = []): Payment
{
    return $order->payment()->create(array_merge([
        'payment_gateway' => 'mpesa',
        'merchant_request_id' => 'mr_123',
        'checkout_request_id' => 'ws_CO_123',
        'transaction_reference' => $order->order_number,
        'response_code' => '0',
        'response_description' => ['result' => 'accepted'],
        'customer_message' => 'Success',
        'status' => 'pending',
        'order_id' => $order->id,
    ], $overrides));
}
