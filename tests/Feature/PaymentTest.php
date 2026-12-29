<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Payment\Models\Payment;

beforeEach(function () {
    config([
        'meta-pixel.enabled' => false,
        'meta-pixel.capi_enabled' => false,
        'payment.paystack.secret_key' => 'test-secret',
        'payment.paystack.base_url' => 'https://api.paystack.co',
        'payment.paypal.mode' => 'sandbox',
        'payment.paypal.client_id' => 'test-client-id',
        'payment.paypal.client_secret' => 'test-client-secret',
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

function darajaCallbackPayload(string $checkoutRequestId, int $resultCode = 0, array $items = []): array
{
    $callback = [
        'MerchantRequestID' => 'mr_123',
        'CheckoutRequestID' => $checkoutRequestId,
        'ResultCode' => $resultCode,
        'ResultDesc' => $resultCode === 0 ? 'The service request is processed successfully.' : 'Request cancelled by user',
    ];

    if ($items !== []) {
        $callback['CallbackMetadata'] = [
            'Item' => collect($items)->map(fn ($value, $name) => [
                'Name' => $name,
                'Value' => $value,
            ])->values()->all(),
        ];
    }

    return ['Body' => ['stkCallback' => $callback]];
}

function paystackSuccessData(string $reference = 'PS_REF_123', int $amount = 400000): array
{
    return [
        'status' => 'success',
        'reference' => $reference,
        'amount' => $amount,
        'currency' => 'KES',
        'gateway_response' => 'Successful',
        'transaction_date' => '2026-01-01T10:00:00.000Z',
        'paid_at' => '2026-01-01T10:00:05.000Z',
        'authorization' => ['authorization_code' => 'AUTH_123'],
    ];
}

test('daraja callback marks a pending order paid and decrements stock', function () {
    $product = makeProduct(['stock_count' => 10]);
    $order = makeOrder(['total_amount' => 4000, 'payment_method' => 'mpesa']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 2);
    $payment = makePayment($order, ['checkout_request_id' => 'ws_CO_123']);

    $payload = darajaCallbackPayload('ws_CO_123', 0, [
        'Amount' => 4000,
        'MpesaReceiptNumber' => 'QK123456',
        'TransactionDate' => 20260101120000,
        'PhoneNumber' => 254712345678,
    ]);

    $this->withSession(['checkout_form_data' => ['full_name' => 'Jane']])
        ->postJson(route('api.daraja.callback'), $payload)
        ->assertOk()
        ->assertJson(['status' => 'success']);

    $order->refresh();
    $payment->refresh();

    expect($order->status)->toBe('paid');
    expect($order->payment_method)->toBe('mpesa');
    expect((float) $order->amount_paid)->toBe(4000.0);
    expect($payment->status)->toBe('paid');
    expect($payment->transaction_reference)->toBe('QK123456');
    expect($payment->response_code)->toBe('0');
    expect($payment->customer_message)->toBe('Payment completed successfully');
    expect($payment->response_description)->toMatchArray([
        'amount' => 4000,
        'mpesa_receipt' => 'QK123456',
        'phone_number' => 254712345678,
    ]);
    expect($product->fresh()->stock_count)->toBe(8);

    // Duplicate callbacks must not decrement stock twice.
    $this->postJson(route('api.daraja.callback'), $payload)
        ->assertOk()
        ->assertJson(['status' => 'success']);
    expect($product->fresh()->stock_count)->toBe(8);
});

test('daraja callback failure marks payment and order failed without touching stock', function () {
    $product = makeProduct(['stock_count' => 10]);
    $order = makeOrder();
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 2);
    $payment = makePayment($order, ['checkout_request_id' => 'ws_CO_FAIL']);

    $this->postJson(route('api.daraja.callback'), darajaCallbackPayload('ws_CO_FAIL', 1032))
        ->assertOk()
        ->assertJson(['status' => 'success']);

    $payment->refresh();
    $order->refresh();

    expect($payment->status)->toBe('failed');
    expect($payment->response_code)->toBe('1032');
    expect($payment->customer_message)->toContain('Payment failed');
    expect($order->status)->toBe('failed');
    expect($product->fresh()->stock_count)->toBe(10);
});

test('daraja callback rejects invalid payloads and unknown payments', function () {
    $this->postJson(route('api.daraja.callback'), ['invalid' => true])
        ->assertStatus(500)
        ->assertJson(['status' => 'error']);

    $this->postJson(route('api.daraja.callback'), darajaCallbackPayload('ws_CO_missing'))
        ->assertStatus(500)
        ->assertJson(['status' => 'error']);
});

test('daraja callback still finalises payment when stock is insufficient', function () {
    $product = makeProduct(['stock_count' => 1]);
    $order = makeOrder();
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 3);
    $payment = makePayment($order, ['checkout_request_id' => 'ws_CO_LOW']);

    $this->postJson(route('api.daraja.callback'), darajaCallbackPayload('ws_CO_LOW', 0, [
        'Amount' => 6000,
        'MpesaReceiptNumber' => 'QK999',
        'TransactionDate' => 20260101120000,
        'PhoneNumber' => 254712345678,
    ]))->assertOk();

    expect($order->fresh()->status)->toBe('paid');
    expect($payment->fresh()->status)->toBe('paid');
    expect($product->fresh()->stock_count)->toBe(-2);
});

test('paystack callback verifies payment, marks it paid, clears session and decrements stock', function () {
    Http::fake([
        '*/transaction/verify/PS_REF_123' => Http::response([
            'status' => true,
            'message' => 'Verification successful',
            'data' => paystackSuccessData(),
        ], 200),
    ]);

    $product = makeProduct(['stock_count' => 10]);
    $order = makeOrder(['total_amount' => 4000, 'payment_method' => 'paystack']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 2);
    $payment = makePayment($order, [
        'payment_gateway' => 'paystack',
        'transaction_reference' => 'PS_REF_123',
        'checkout_request_id' => 'PAYSTACK_PS_REF_123',
    ]);

    $this->withSession([
        'cart' => [$product->id => 2],
        'checkout_form_data' => ['full_name' => 'Jane'],
        'pending_paystack_order_id' => $order->id,
    ])
        ->get(route('paystack.callback', ['reference' => 'PS_REF_123']))
        ->assertRedirect(route('checkout.success'))
        ->assertSessionMissing('cart')
        ->assertSessionMissing('pending_paystack_order_id')
        ->assertSessionHas('order_number', $order->order_number);

    $order->refresh();
    $payment->refresh();

    expect($order->status)->toBe('paid');
    expect((float) $order->amount_paid)->toBe(4000.0);
    expect($payment->status)->toBe('paid');
    expect($payment->response_description)->toMatchArray([
        'amount' => 4000,
        'currency' => 'KES',
        'reference' => 'PS_REF_123',
    ]);
    expect($product->fresh()->stock_count)->toBe(8);
});

test('paystack callback marks failed payments without touching stock', function () {
    Http::fake([
        '*/transaction/verify/PS_FAIL' => Http::response([
            'status' => true,
            'message' => 'Verification successful',
            'data' => [
                'status' => 'failed',
                'reference' => 'PS_FAIL',
                'gateway_response' => 'Declined',
            ],
        ], 200),
    ]);

    $product = makeProduct(['stock_count' => 10]);
    $order = makeOrder(['payment_method' => 'paystack']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 2);
    $payment = makePayment($order, [
        'payment_gateway' => 'paystack',
        'transaction_reference' => 'PS_FAIL',
    ]);

    $this->get(route('paystack.callback', ['reference' => 'PS_FAIL']))
        ->assertRedirect(route('checkout-page'));

    expect($payment->fresh()->status)->toBe('failed');
    expect($payment->fresh()->response_code)->toBe('99');
    expect($order->fresh()->status)->toBe('payment_pending');
    expect($product->fresh()->stock_count)->toBe(10);
});

test('paystack callback handles missing reference and failed verification', function () {
    $this->get(route('paystack.callback'))
        ->assertRedirect(route('checkout-page'))
        ->assertSessionHas('error', 'Invalid payment reference');

    Http::fake([
        '*/transaction/verify/PS_BAD' => Http::response([
            'status' => false,
            'message' => 'Verification failed',
        ], 400),
    ]);

    $this->get(route('paystack.callback', ['reference' => 'PS_BAD']))
        ->assertRedirect(route('shop-page'));
});

test('paystack webhook rejects invalid signatures and processes valid charge success events', function () {
    $product = makeProduct(['stock_count' => 10]);
    $order = makeOrder(['total_amount' => 4000, 'payment_method' => 'paystack']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 2);
    $payment = makePayment($order, [
        'payment_gateway' => 'paystack',
        'transaction_reference' => 'PS_HOOK_1',
    ]);

    $event = [
        'event' => 'charge.success',
        'data' => paystackSuccessData('PS_HOOK_1'),
    ];
    $payload = json_encode($event);

    $this->call('POST', route('api.paystack.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => 'invalid-signature',
    ], $payload)->assertStatus(401);

    expect($payment->fresh()->status)->toBe('pending');

    $this->call('POST', route('api.paystack.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $payload, 'test-secret'),
    ], $payload)->assertOk()->assertJson(['status' => 'success']);

    expect($payment->fresh()->status)->toBe('paid');
    expect($order->fresh()->status)->toBe('paid');
    expect($product->fresh()->stock_count)->toBe(8);

    // Replaying the webhook should not decrement stock again.
    $this->call('POST', route('api.paystack.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $payload, 'test-secret'),
    ], $payload)->assertOk();

    expect($product->fresh()->stock_count)->toBe(8);
});

test('paypal capture completes a pending payment and decrements stock', function () {
    Http::fake([
        '*oauth2/token' => Http::response(['access_token' => 'paypal-token'], 200),
        '*/v2/checkout/orders/PAYPAL-ORDER-1/capture' => Http::response([
            'id' => 'PAYPAL-ORDER-1',
            'status' => 'COMPLETED',
            'purchase_units' => [
                [
                    'payments' => [
                        'captures' => [
                            [
                                'id' => 'CAPTURE-1',
                                'status' => 'COMPLETED',
                                'amount' => ['value' => '30.80', 'currency_code' => 'USD'],
                                'create_time' => '2026-01-01T10:00:00Z',
                                'update_time' => '2026-01-01T10:00:05Z',
                                'final_capture' => true,
                            ],
                        ],
                    ],
                ],
            ],
        ], 201),
    ]);

    $product = makeProduct(['stock_count' => 5]);
    $order = makeOrder(['total_amount' => 4000, 'payment_method' => 'paypal']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 2);
    $payment = makePayment($order, [
        'payment_gateway' => 'paypal',
        'merchant_request_id' => 'PAYPAL-ORDER-1',
        'transaction_reference' => 'PAYPAL-ORDER-1',
    ]);

    $this->withSession(['cart' => [$product->id => 2]])
        ->get(route('paypal.capture', ['token' => 'PAYPAL-ORDER-1', 'PayerID' => 'PAYER-1']))
        ->assertRedirect(route('checkout.success'))
        ->assertSessionMissing('cart')
        ->assertSessionHas('order_number', $order->order_number);

    $order->refresh();
    $payment->refresh();

    expect($order->status)->toBe('paid');
    expect($payment->status)->toBe('paid');
    expect($payment->transaction_reference)->toBe('CAPTURE-1');
    expect($payment->response_code)->toBe('COMPLETED');
    expect($product->fresh()->stock_count)->toBe(3);
});

test('paypal capture failure updates payment and redirects back to checkout', function () {
    Http::fake([
        '*oauth2/token' => Http::response(['access_token' => 'paypal-token'], 200),
        '*/v2/checkout/orders/PAYPAL-ORDER-2/capture' => Http::response([
            'id' => 'PAYPAL-ORDER-2',
            'status' => 'FAILED',
            'message' => 'Payer denied',
        ], 200),
    ]);

    $product = makeProduct(['stock_count' => 5]);
    $order = makeOrder(['total_amount' => 2000, 'payment_method' => 'paypal']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 1);
    $payment = makePayment($order, [
        'payment_gateway' => 'paypal',
        'merchant_request_id' => 'PAYPAL-ORDER-2',
        'transaction_reference' => 'PAYPAL-ORDER-2',
    ]);

    $this->get(route('paypal.capture', ['token' => 'PAYPAL-ORDER-2']))
        ->assertRedirect(route('checkout-page'));

    expect($payment->fresh()->status)->toBe('failed');
    expect($payment->fresh()->customer_message)->toContain('Payer denied');
    expect($order->fresh()->status)->toBe('payment_pending');
    expect($product->fresh()->stock_count)->toBe(5);
});

test('paypal capture rejects missing token and failed capture responses', function () {
    $this->get(route('paypal.capture'))
        ->assertRedirect(route('checkout-page'));

    Http::fake([
        '*oauth2/token' => Http::response(['access_token' => 'paypal-token'], 200),
        '*/v2/checkout/orders/PAYPAL-BAD/capture' => Http::response([
            'name' => 'RESOURCE_NOT_FOUND',
            'message' => 'Order not found',
        ], 404),
    ]);

    $this->get(route('paypal.capture', ['token' => 'PAYPAL-BAD']))
        ->assertRedirect(route('checkout-page'));
});

test('paypal webhook processes completed capture events', function () {
    $product = makeProduct(['stock_count' => 6]);
    $order = makeOrder(['total_amount' => 2000, 'payment_method' => 'paypal']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 2);
    $payment = makePayment($order, [
        'payment_gateway' => 'paypal',
        'merchant_request_id' => 'PAYPAL-ORDER-3',
        'transaction_reference' => 'PAYPAL-ORDER-3',
    ]);

    $this->postJson(route('api.paypal.webhook'), [
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
        'resource' => [
            'id' => 'CAPTURE-3',
            'status' => 'COMPLETED',
            'supplementary_data' => [
                'related_ids' => ['order_id' => 'PAYPAL-ORDER-3'],
            ],
        ],
    ])->assertOk()->assertJson(['status' => 'success']);

    expect($payment->fresh()->status)->toBe('paid');
    expect($payment->fresh()->transaction_reference)->toBe('CAPTURE-3');
    expect($order->fresh()->status)->toBe('paid');
    expect($product->fresh()->stock_count)->toBe(4);
});

test('paypal cancel redirects to checkout with a notice', function () {
    $this->get(route('paypal.cancel', ['token' => 'PAYPAL-ORDER-1']))
        ->assertRedirect(route('checkout-page'));
});

test('retry stk push updates a failed payment when the session owns the order', function () {
    Http::fake([
        '*oauth/v1/generate*' => Http::response(['access_token' => 'test-token'], 200),
        '*stkpush/v1/processrequest*' => Http::response([
            'MerchantRequestID' => 'mr_retry',
            'CheckoutRequestID' => 'ws_CO_retry_new',
            'ResponseCode' => '0',
            'ResponseDescription' => 'Accepted',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ], 200),
    ]);

    $product = makeProduct();
    $order = makeOrder(['order_number' => 'ord_RETRY_1', 'status' => 'failed']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 1);
    $payment = makePayment($order, [
        'status' => 'failed',
        'checkout_request_id' => 'ws_CO_old',
    ]);

    $this->withSession(['order_number' => 'ord_RETRY_1'])
        ->post(route('checkout.retry-stk', ['order' => 'ord_RETRY_1']))
        ->assertRedirect(route('checkout.waiting'));

    $payment->refresh();
    $order->refresh();

    expect($payment->status)->toBe('pending');
    expect($payment->checkout_request_id)->toBe('ws_CO_retry_new');
    expect($payment->merchant_request_id)->toBe('mr_retry');
    expect($order->status)->toBe('payment_pending');
});

test('retry stk push creates a payment record when none exists yet', function () {
    Http::fake([
        '*oauth/v1/generate*' => Http::response(['access_token' => 'test-token'], 200),
        '*stkpush/v1/processrequest*' => Http::response([
            'MerchantRequestID' => 'mr_new',
            'CheckoutRequestID' => 'ws_CO_new',
            'ResponseCode' => '0',
            'ResponseDescription' => 'Accepted',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ], 200),
    ]);

    $product = makeProduct();
    $order = makeOrder(['order_number' => 'ord_RETRY_2', 'status' => 'failed']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 1);

    $this->withSession(['order_number' => 'ord_RETRY_2'])
        ->post(route('checkout.retry-stk', ['order' => $order->id]))
        ->assertRedirect(route('checkout.waiting'));

    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    expect($payment->payment_gateway)->toBe('mpesa');
    expect($payment->status)->toBe('pending');
    expect($payment->checkout_request_id)->toBe('ws_CO_new');
    expect($order->fresh()->status)->toBe('payment_pending');
});

test('retry stk push is forbidden for users without session ownership', function () {
    $order = makeOrder(['order_number' => 'ord_RETRY_3', 'status' => 'failed']);
    makeOrderDelivery($order);

    $this->post(route('checkout.retry-stk', ['order' => 'ord_RETRY_3']))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->post(route('checkout.retry-stk', ['order' => 'ord_RETRY_3']))
        ->assertForbidden();
});

test('staff can retry payment from admin orders and cannot retry paid orders', function () {
    Http::fake([
        '*oauth/v1/generate*' => Http::response(['access_token' => 'test-token'], 200),
        '*stkpush/v1/processrequest*' => Http::response([
            'MerchantRequestID' => 'mr_staff',
            'CheckoutRequestID' => 'ws_CO_staff',
            'ResponseCode' => '0',
            'ResponseDescription' => 'Accepted',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ], 200),
    ]);

    $product = makeProduct();
    $order = makeOrder(['order_number' => 'ord_STAFF_1', 'status' => 'failed']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 1);
    $payment = makePayment($order, ['status' => 'failed']);

    $this->actingAs(adminUser())
        ->from(route('orders.index'))
        ->post(route('orders.request_stkpush', ['order' => $order->id]))
        ->assertRedirect(route('orders.index'));

    expect($payment->fresh()->status)->toBe('pending');
    expect($order->fresh()->status)->toBe('payment_pending');

    $paidOrder = makeOrder(['order_number' => 'ord_STAFF_2', 'status' => 'paid']);
    makeOrderDelivery($paidOrder);
    $paidPayment = makePayment($paidOrder, ['status' => 'paid']);

    Http::preventStrayRequests();

    $this->actingAs(adminUser())
        ->from(route('orders.index'))
        ->post(route('orders.request_stkpush', ['order' => $paidOrder->id]))
        ->assertRedirect(route('orders.index'));

    expect($paidPayment->fresh()->status)->toBe('paid');
});

test('waiting and success pages render the session order and redirect when missing', function () {
    $product = makeProduct();
    $order = makeOrder(['total_amount' => 2000, 'payment_method' => 'mpesa', 'status' => 'paid']);
    makeOrderDelivery($order);
    makeOrderItem($order, $product, 1);
    makePayment($order, ['status' => 'paid']);

    $this->get(route('checkout.waiting'))
        ->assertRedirect(route('shop-page'));
    $this->get(route('checkout.success'))
        ->assertRedirect(route('shop-page'));

    $this->withSession(['order_number' => $order->order_number])
        ->get(route('checkout.waiting'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/Waiting')
            ->where('order_number', $order->order_number)
            ->where('order.id', $order->id));

    $this->withSession(['order_number' => $order->order_number])
        ->get(route('checkout.success'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/Success')
            ->where('order_number', $order->order_number)
            ->where('payment_method', 'mpesa')
            ->where('order.id', $order->id))
        ->assertSessionHas('meta_purchase')
        ->assertSessionMissing('order_number');
});

test('order status endpoint returns payment state or not found', function () {
    $order = makeOrder(['status' => 'payment_pending']);
    makePayment($order, [
        'status' => 'pending',
        'customer_message' => 'Awaiting customer confirmation',
    ]);

    $this->getJson(route('api.orders.status', ['orderNumber' => $order->order_number]))
        ->assertOk()
        ->assertJson([
            'order_status' => 'payment_pending',
            'payment_status' => 'pending',
            'message' => 'Awaiting customer confirmation',
        ]);

    $this->getJson(route('api.orders.status', ['orderNumber' => 'ord_missing']))
        ->assertNotFound()
        ->assertJson(['status' => 'not_found']);
});
