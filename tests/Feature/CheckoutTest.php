<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Payment\Models\Payment;
use Modules\Sales\Models\OrderDelivery;
use Modules\Sales\Models\OrderItem;
use Modules\Sales\Models\Sale;

function checkoutPayload(array $overrides = []): array
{
    return array_merge([
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone_number' => '254712345678',
        'delivery_method' => 'shop',
        'location' => null,
        'area' => null,
        'address' => null,
        'additional_information' => null,
        'payment_method' => 'mpesa',
    ], $overrides);
}

beforeEach(function () {
    config([
        'meta-pixel.enabled' => false,
        'meta-pixel.capi_enabled' => false,
        'payment.paystack.secret_key' => 'test-secret',
        'payment.paystack.base_url' => 'https://api.paystack.co',
        'payment.paypal.client_id' => 'test-client-id',
        'payment.paypal.client_secret' => 'test-client-secret',
        'payment.paypal.mode' => 'sandbox',
        'payment.mpesa.environment' => 'sandbox',
        'payment.mpesa.consumer_key' => 'test-consumer-key',
        'payment.mpesa.consumer_secret' => 'test-consumer-secret',
        'payment.mpesa.shortcode' => '174379',
        'payment.mpesa.till' => '174379',
        'payment.mpesa.passkey' => 'test-passkey',
        'payment.mpesa.callback_url' => 'https://example.test/mpesa/callback',
    ]);
    Cache::flush();
});

test('checkout page redirects to shop when the cart is empty', function () {
    $this->get(route('checkout-page'))
        ->assertRedirect(route('shop-page'));
});

test('checkout page renders cart summary, delivery options and defaults', function () {
    $user = User::factory()->create([
        'first_name' => 'Mary',
        'last_name' => 'Wanjiku',
        'email' => 'mary@example.com',
        'phone_number' => '254712345678',
    ]);

    $location = makeLocation();
    $area = makeArea($location, 'Westlands', 250);
    $product = makeProduct(['selling_price' => 2000]);

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 2]])
        ->get(route('checkout-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/Index')
            ->where('cart_count', 2)
            ->where('cart_subtotal', 4000)
            ->has('locations', 1)
            ->has('areas', 1)
            ->where('defaults.full_name', 'Mary Wanjiku')
            ->where('defaults.email', 'mary@example.com')
            ->where('defaults.phone_number', '254712345678')
            ->where('defaults.delivery_method', 'shop')
            ->where('defaults.payment_method', 'mpesa')
            ->where('meta.initiate_checkout.value', 4000)
            ->where('meta.initiate_checkout.currency', 'KES')
            ->where('meta.initiate_checkout.num_items', 2));

    expect(session('meta_initiate_checkout'))->toMatchArray([
        'value' => 4000,
        'currency' => 'KES',
        'num_items' => 2,
    ]);
    expect($location->id)->not->toBeNull();
    expect($area->id)->not->toBeNull();
});

test('checkout validates required fields, delivery details and phone formats', function () {
    $this->from(route('checkout-page'))
        ->post(route('checkout.store'), [])
        ->assertSessionHasErrors(['full_name', 'email', 'delivery_method', 'payment_method', 'phone_number']);

    $this->from(route('checkout-page'))
        ->post(route('checkout.store'), checkoutPayload([
            'delivery_method' => 'delivery',
            'payment_method' => 'mpesa',
            'phone_number' => '12345',
        ]))
        ->assertSessionHasErrors(['location', 'area', 'address', 'phone_number']);

    $this->from(route('checkout-page'))
        ->post(route('checkout.store'), checkoutPayload([
            'payment_method' => 'paystack',
            'phone_number' => '1234567890123456',
        ]))
        ->assertSessionHasErrors(['phone_number']);

    $this->from(route('checkout-page'))
        ->post(route('checkout.store'), checkoutPayload([
            'email' => 'Not-An-Email',
            'payment_method' => 'kcb_mpesa',
        ]))
        ->assertSessionHasErrors(['email', 'payment_method']);

    expect(Sale::count())->toBe(0);
});

test('mpesa checkout creates the order, initiates stk push and clears the cart', function () {
    Http::fake([
        '*oauth/v1/generate*' => Http::response(['access_token' => 'test-token'], 200),
        '*stkpush/v1/processrequest*' => Http::response([
            'MerchantRequestID' => 'mr_test_123',
            'CheckoutRequestID' => 'ws_CO_test_123',
            'ResponseCode' => '0',
            'ResponseDescription' => 'Accept the service request successfully.',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ], 200),
    ]);

    $location = makeLocation();
    $area = makeArea($location, 'Westlands', 200);
    $product = makeProduct([
        'selling_price' => 2000,
        'buying_price' => 1200,
        'stock_count' => 10,
    ]);

    $this->withSession(['cart' => [$product->id => 2]])
        ->from(route('checkout-page'))
        ->post(route('checkout.store'), checkoutPayload([
            'phone_number' => '0712345678',
            'delivery_method' => 'delivery',
            'location' => $location->id,
            'area' => $area->id,
            'address' => '12 Riverside Drive',
            'additional_information' => 'Call on arrival',
            'payment_method' => 'mpesa',
        ]))
        ->assertRedirect(route('checkout.waiting'))
        ->assertSessionMissing('cart');

    $order = Sale::firstOrFail();
    expect($order->order_number)->toMatch('/^ord_[A-Z0-9]{6}_\d{6}$/');
    expect($order->order_type)->toBe(1);
    expect((float) $order->total_amount)->toBe(4200.0);
    expect($order->payment_method)->toBe('mpesa');
    expect($order->status)->toBe('payment_pending');
    expect($order->user_id)->toBeNull();

    $delivery = OrderDelivery::where('order_id', $order->id)->firstOrFail();
    expect($delivery->full_name)->toBe('Jane Doe');
    expect($delivery->email)->toBe('jane@example.com');
    expect($delivery->phone_number)->toBe('254712345678');
    expect($delivery->address)->toBe('12 Riverside Drive');
    expect($delivery->location)->toBe($location->location_name);
    expect($delivery->area)->toBe('Westlands');
    expect((float) $delivery->shipping_cost)->toBe(200.0);
    expect($delivery->additional_information)->toBe('Call on arrival');

    $item = OrderItem::where('order_id', $order->id)->firstOrFail();
    expect($item->product_id)->toBe($product->id);
    expect($item->quantity)->toBe(2);
    expect((float) $item->buying_price)->toBe(1200.0);
    expect((float) $item->selling_price)->toBe(2000.0);

    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    expect($payment->payment_gateway)->toBe('mpesa');
    expect($payment->status)->toBe('pending');
    expect($payment->merchant_request_id)->toBe('mr_test_123');
    expect($payment->checkout_request_id)->toBe('ws_CO_test_123');
    expect($payment->response_code)->toBe('0');
    expect($payment->transaction_reference)->toBe($order->order_number);

    expect(session('order_number'))->toBe($order->order_number);
    expect(session('order_id'))->toBe($order->id);
    expect(session('checkout_form_data.full_name'))->toBe('Jane Doe');
    expect((int) session('checkout_selected_location'))->toBe($location->id);
    expect((int) session('checkout_selected_area'))->toBe($area->id);
    expect($product->fresh()->stock_count)->toBe(10);
});

test('shop pickup checkout creates an order with zero shipping cost', function () {
    Http::fake([
        '*oauth/v1/generate*' => Http::response(['access_token' => 'test-token'], 200),
        '*stkpush/v1/processrequest*' => Http::response([
            'MerchantRequestID' => 'mr_shop',
            'CheckoutRequestID' => 'ws_CO_shop',
            'ResponseCode' => '0',
            'ResponseDescription' => 'Accepted',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ], 200),
    ]);

    $product = makeProduct(['selling_price' => 1500]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect(route('checkout.waiting'));

    $order = Sale::firstOrFail();
    expect((float) $order->total_amount)->toBe(1500.0);

    $delivery = OrderDelivery::where('order_id', $order->id)->firstOrFail();
    expect($delivery->address)->toBe('Shop');
    expect($delivery->location)->toBe('Shop');
    expect($delivery->area)->toBe('Shop');
    expect((float) $delivery->shipping_cost)->toBe(0.0);
});

test('checkout stops before creating an order when stock is insufficient', function () {
    Http::preventStrayRequests();

    $product = makeProduct(['selling_price' => 2000, 'stock_count' => 1]);

    $this->withSession(['cart' => [$product->id => 2]])
        ->from(route('checkout-page'))
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect(route('cart-page'));

    expect(Sale::count())->toBe(0);
    expect($product->fresh()->stock_count)->toBe(1);
});

test('failed mpesa initiation does not create an order and keeps the cart for retry', function () {
    Http::fake([
        '*oauth/v1/generate*' => Http::response(['access_token' => 'test-token'], 200),
        '*stkpush/v1/processrequest*' => Http::response([
            'MerchantRequestID' => 'mr_fail',
            'CheckoutRequestID' => 'ws_CO_fail',
            'ResponseCode' => '1',
            'ResponseDescription' => 'Failed',
            'CustomerMessage' => 'Request cancelled',
        ], 200),
    ]);

    $product = makeProduct(['selling_price' => 2000]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->from(route('checkout-page'))
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect(route('checkout-page'))
        ->assertSessionHas('cart', [$product->id => 1])
        ->assertSessionMissing('order_number');

    expect(Sale::count())->toBe(0);
    expect(OrderDelivery::count())->toBe(0);
    expect(OrderItem::count())->toBe(0);
    expect(Payment::count())->toBe(0);
});

test('a failed mpesa payment after initiation leaves the cart cleared so retries reuse the same order', function () {
    Http::fake([
        '*oauth/v1/generate*' => Http::response(['access_token' => 'test-token'], 200),
        '*stkpush/v1/processrequest*' => Http::response([
            'MerchantRequestID' => 'mr_callback_fail',
            'CheckoutRequestID' => 'ws_CO_callback_fail',
            'ResponseCode' => '0',
            'ResponseDescription' => 'Accepted',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ], 200),
    ]);

    $product = makeProduct(['selling_price' => 2000]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect(route('checkout.waiting'))
        ->assertSessionMissing('cart');

    $order = Sale::firstOrFail();

    $this->postJson(route('api.daraja.callback'), [
        'Body' => [
            'stkCallback' => [
                'MerchantRequestID' => 'mr_callback_fail',
                'CheckoutRequestID' => 'ws_CO_callback_fail',
                'ResultCode' => 1032,
                'ResultDesc' => 'Request cancelled by user',
            ],
        ],
    ])->assertOk();

    expect($order->fresh()->status)->toBe('failed');
    expect($order->payment->fresh()->status)->toBe('failed');
    expect(session('cart'))->toBeNull();
    expect(Sale::count())->toBe(1);

    Http::fake([
        '*oauth/v1/generate*' => Http::response(['access_token' => 'test-token'], 200),
        '*stkpush/v1/processrequest*' => Http::response([
            'MerchantRequestID' => 'mr_callback_retry',
            'CheckoutRequestID' => 'ws_CO_callback_retry',
            'ResponseCode' => '0',
            'ResponseDescription' => 'Accepted',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ], 200),
    ]);

    $this->withSession(['order_number' => $order->order_number])
        ->post(route('checkout.retry-stk', ['order' => $order->order_number]))
        ->assertRedirect(route('checkout.waiting'));

    expect(Sale::count())->toBe(1);
    expect(Payment::count())->toBe(1);
    expect($order->fresh()->status)->toBe('payment_pending');
    expect($order->payment->fresh()->status)->toBe('pending');
});

test('paystack checkout creates a pending payment and redirects to paystack', function () {
    Http::fake([
        '*/transaction/initialize' => Http::response([
            'status' => true,
            'message' => 'Authorization URL created',
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/test',
                'access_code' => 'test-access',
                'reference' => 'PS_REF_123',
            ],
        ], 200),
    ]);

    $product = makeProduct(['selling_price' => 2000]);

    $this->withSession(['cart' => [$product->id => 2]])
        ->post(route('checkout.store'), checkoutPayload([
            'payment_method' => 'paystack',
            'phone_number' => '254712345678',
        ]))
        ->assertRedirect('https://checkout.paystack.com/test');

    $order = Sale::firstOrFail();
    expect($order->payment_method)->toBe('paystack');
    expect((float) $order->total_amount)->toBe(4000.0);

    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    expect($payment->payment_gateway)->toBe('paystack');
    expect($payment->status)->toBe('pending');
    expect($payment->merchant_request_id)->toBe('PS_REF_123');
    expect($payment->transaction_reference)->toStartWith('PS_');
    expect($payment->checkout_request_id)->toBe('PAYSTACK_'.$payment->transaction_reference);
    expect(session('pending_paystack_order_id'))->toBe($order->id);
    expect(session('cart'))->toBe([$product->id => 2]);
});

test('paystack initialization failure redirects back to checkout', function () {
    Http::fake([
        '*/transaction/initialize' => Http::response([
            'status' => false,
            'message' => 'Invalid key',
        ], 401),
    ]);

    $product = makeProduct(['selling_price' => 2000]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('checkout.store'), checkoutPayload([
            'payment_method' => 'paystack',
        ]))
        ->assertRedirect(route('checkout-page'));

    expect(Sale::count())->toBe(1);
    expect(Payment::count())->toBe(0);
});

test('paypal checkout creates a pending payment and redirects to the approval url', function () {
    Http::fake([
        'https://api.exchangerate-api.com/v4/latest/KES' => Http::response([
            'rates' => ['USD' => 0.0077],
        ], 200),
        '*oauth2/token' => Http::response(['access_token' => 'paypal-token'], 200),
        '*/v2/checkout/orders' => Http::response([
            'id' => 'PAYPAL-ORDER-1',
            'status' => 'CREATED',
            'links' => [
                ['rel' => 'self', 'href' => 'https://api-m.sandbox.paypal.com/v2/checkout/orders/PAYPAL-ORDER-1'],
                ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORDER-1'],
            ],
        ], 201),
    ]);

    $product = makeProduct(['selling_price' => 2000]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('checkout.store'), checkoutPayload([
            'payment_method' => 'paypal',
            'phone_number' => '+254712345678',
        ]))
        ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORDER-1');

    $order = Sale::firstOrFail();
    expect($order->payment_method)->toBe('paypal');
    expect((float) $order->total_amount)->toBe(2000.0);

    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    expect($payment->payment_gateway)->toBe('paypal');
    expect($payment->status)->toBe('pending');
    expect($payment->merchant_request_id)->toBe('PAYPAL-ORDER-1');
    expect($payment->transaction_reference)->toBe('PAYPAL-ORDER-1');
});

test('paypal initialization failure redirects back to checkout', function () {
    Http::fake([
        'https://api.exchangerate-api.com/v4/latest/KES' => Http::response([
            'rates' => ['USD' => 0.0077],
        ], 200),
        '*oauth2/token' => Http::response(['access_token' => 'paypal-token'], 200),
        '*/v2/checkout/orders' => Http::response([
            'name' => 'INTERNAL_SERVER_ERROR',
            'message' => 'Something went wrong',
        ], 500),
    ]);

    $product = makeProduct(['selling_price' => 2000]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('checkout.store'), checkoutPayload([
            'payment_method' => 'paypal',
        ]))
        ->assertRedirect(route('checkout-page'));

    expect(Sale::count())->toBe(1);
    expect(Payment::count())->toBe(0);
});
