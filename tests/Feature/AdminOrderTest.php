<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Payment\Models\Payment;
use Modules\Sales\Models\OrderDelivery;
use Modules\Sales\Models\OrderItem;
use Modules\Sales\Models\Sale;

test('staff can view orders with counts, filters and searches', function () {
    $staff = adminUser();
    $product = makeProduct(['title' => 'Shea Butter']);

    $paidOrder = makeOrder([
        'order_number' => 'ord_PAID_281226',
        'total_amount' => 2000,
        'status' => 'paid',
    ]);
    makeOrderDelivery($paidOrder, [
        'full_name' => 'Jane Paid',
        'email' => 'paid@example.com',
        'phone_number' => '254700000001',
        'delivery_status' => 'processed',
    ]);
    makePayment($paidOrder, ['status' => 'paid']);

    $unpaidOrder = makeOrder([
        'order_number' => 'ord_UNPAID_281226',
        'total_amount' => 1500,
        'status' => 'payment_pending',
    ]);
    makeOrderDelivery($unpaidOrder, [
        'full_name' => 'John Unpaid',
        'email' => 'unpaid@example.com',
        'phone_number' => '254700000002',
        'delivery_status' => 'pending',
    ]);
    makePayment($unpaidOrder, ['status' => 'pending']);

    $invalidOrder = makeOrder([
        'order_number' => 'ord_INVALID_281226',
        'total_amount' => 800,
        'status' => 'failed',
    ]);
    makeOrderItem($invalidOrder, $product, 2);

    $this->actingAs($staff)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/orders/Index')
            ->where('count_orders', 3)
            ->where('count_unpaid_orders', 2)
            ->where('count_undelivered_orders', 1)
            ->where('count_invalid_orders', 1)
            ->has('orders.data', 2)
            ->has('orders_without_delivery', 1)
            ->where('orders_without_delivery.0.id', $invalidOrder->id));

    $this->actingAs($staff)
        ->get(route('orders.index', ['search' => 'ord_PAID_281226']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('orders.total', 1)
            ->where('orders.data.0.order_number', 'ord_PAID_281226'));

    $this->actingAs($staff)
        ->get(route('orders.index', ['search' => 'John']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('orders.total', 1)
            ->where('orders.data.0.order_number', 'ord_UNPAID_281226'));

    $this->actingAs($staff)
        ->get(route('orders.index', ['search' => 'unpaid@example.com']))
        ->assertInertia(fn (Assert $page) => $page->where('orders.total', 1));

    $this->actingAs($staff)
        ->get(route('orders.index', ['search' => '254700000001']))
        ->assertInertia(fn (Assert $page) => $page->where('orders.total', 1));
});

test('staff can view and update order delivery information', function () {
    $cashier = User::factory()->cashier()->create();
    $product = makeProduct();
    $order = makeOrder();
    $delivery = makeOrderDelivery($order);
    makeOrderItem($order, $product, 2);
    makePayment($order);

    $this->actingAs($cashier)
        ->get(route('orders.edit', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/orders/Edit')
            ->where('order.id', $order->id)
            ->has('order.order_delivery')
            ->has('order.order_items', 1)
            ->has('order.payment'));

    $this->actingAs($cashier)
        ->put(route('orders.update', $order), [
            'additional_information' => 'Call on arrival',
            'delivery_status' => 'processed',
        ])
        ->assertRedirect(route('orders.index'));

    $delivery->refresh();
    expect($delivery->additional_information)->toBe('Call on arrival');
    expect($delivery->delivery_status)->toBe('processed');

    $this->actingAs($cashier)
        ->from(route('orders.edit', $order))
        ->put(route('orders.update', $order), [
            'additional_information' => str_repeat('a', 256),
            'delivery_status' => 'shipped',
        ])
        ->assertSessionHasErrors(['additional_information', 'delivery_status']);

    expect($delivery->fresh()->delivery_status)->toBe('processed');
});

test('staff can delete orders and related records are removed', function () {
    $staff = adminUser();
    $product = makeProduct();
    $order = makeOrder();
    makeOrderDelivery($order);
    makeOrderItem($order, $product);
    makePayment($order);

    $this->actingAs($staff)
        ->delete(route('orders.destroy', $order))
        ->assertRedirect(route('orders.index'));

    expect(Sale::find($order->id))->toBeNull();
    expect(OrderDelivery::where('order_id', $order->id)->count())->toBe(0);
    expect(OrderItem::where('order_id', $order->id)->count())->toBe(0);
    expect(Payment::where('order_id', $order->id)->count())->toBe(0);
});

test('customers see only their own orders in the account area', function () {
    $customer = User::factory()->create(['email' => 'customer@example.com']);
    $other = User::factory()->create(['email' => 'other@example.com']);
    $product = makeProduct();

    $ownOrder = makeOrder(['user_id' => $customer->id, 'order_number' => 'ord_OWN']);
    makeOrderDelivery($ownOrder, ['email' => 'someone-else@example.com']);
    makePayment($ownOrder, ['status' => 'paid']);

    $emailMatchedOrder = makeOrder(['user_id' => null, 'order_number' => 'ord_EMAIL']);
    makeOrderDelivery($emailMatchedOrder, ['email' => 'customer@example.com']);

    $otherOrder = makeOrder(['user_id' => $other->id, 'order_number' => 'ord_OTHER']);
    makeOrderDelivery($otherOrder, ['email' => 'other@example.com']);
    makePayment($otherOrder, ['status' => 'paid']);
    makeOrderItem($otherOrder, $product);

    $this->actingAs($customer)
        ->get(route('users-orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('account/Orders')
            ->where('count_orders', 2)
            ->where('count_paid', 1)
            ->where('count_unpaid', 1)
            ->has('orders', 2));
});

test('guests and customers are blocked from staff order management', function () {
    $order = makeOrder();
    makeOrderDelivery($order);

    $this->get(route('orders.index'))->assertRedirect(route('login'));
    $this->get(route('users-orders.index'))->assertRedirect(route('login'));

    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('orders.index'))
        ->assertForbidden();

    $this->actingAs($customer)
        ->put(route('orders.update', $order), ['delivery_status' => 'processed'])
        ->assertForbidden();

    $this->actingAs($customer)
        ->delete(route('orders.destroy', $order))
        ->assertForbidden();

    expect(Sale::find($order->id))->not->toBeNull();
});
