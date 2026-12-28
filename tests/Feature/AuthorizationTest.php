<?php

use App\Models\User;

test('guests are redirected to login on protected routes', function () {
    $order = makeOrder();
    makeOrderDelivery($order);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('users-orders.index'))->assertRedirect(route('login'));
    $this->get(route('users-reviews.index'))->assertRedirect(route('login'));
    $this->get(route('products.index'))->assertRedirect(route('login'));
    $this->get(route('orders.index'))->assertRedirect(route('login'));
    $this->get(route('users.index'))->assertRedirect(route('login'));
    $this->get(route('blogs.index'))->assertRedirect(route('login'));
    $this->get(route('contact-messages.index'))->assertRedirect(route('login'));
    $this->get(route('delivery-locations.index'))->assertRedirect(route('login'));
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});

test('unverified users are redirected to email verification', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->get(route('products.index'))
        ->assertRedirect(route('verification.notice'));
});

test('inactive users are blocked from authenticated and admin routes', function () {
    $inactiveCustomer = User::factory()->inactive()->create();
    $inactiveAdmin = User::factory()->inactive()->admin()->create();

    $this->actingAs($inactiveCustomer)
        ->get(route('dashboard'))
        ->assertForbidden();

    $this->actingAs($inactiveCustomer)
        ->get(route('users-orders.index'))
        ->assertForbidden();

    $this->actingAs($inactiveAdmin)
        ->get(route('products.index'))
        ->assertForbidden();

    $this->actingAs($inactiveAdmin)
        ->get(route('users.index'))
        ->assertForbidden();
});

test('customers cannot access admin or staff management routes', function () {
    $customer = User::factory()->create();

    foreach ([
        'products.index',
        'product-categories.index',
        'product-offers.index',
        'orders.index',
        'contact-messages.index',
        'blogs.index',
        'blog-categories.index',
        'delivery-locations.index',
        'delivery-areas.index',
        'users.index',
    ] as $route) {
        $this->actingAs($customer)
            ->get(route($route))
            ->assertForbidden();
    }

    // Customers are allowed to reach their own dashboard.
    $this->actingAs($customer)
        ->get(route('dashboard'))
        ->assertOk();
});

test('cashiers can access shared staff routes but not admin-only routes', function () {
    $cashier = User::factory()->cashier()->create();
    $order = makeOrder();
    makeOrderDelivery($order);

    $this->actingAs($cashier)
        ->get(route('dashboard'))
        ->assertOk();

    $this->actingAs($cashier)
        ->get(route('orders.index'))
        ->assertOk();

    $this->actingAs($cashier)
        ->get(route('orders.edit', $order))
        ->assertOk();

    $this->actingAs($cashier)
        ->get(route('contact-messages.index'))
        ->assertOk();

    $this->actingAs($cashier)
        ->get(route('products.index'))
        ->assertForbidden();

    $this->actingAs($cashier)
        ->get(route('blogs.index'))
        ->assertForbidden();

    $this->actingAs($cashier)
        ->get(route('delivery-locations.index'))
        ->assertForbidden();

    $this->actingAs($cashier)
        ->get(route('users.index'))
        ->assertForbidden();
});

test('admins can access admin routes but not super admin only capabilities', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('products.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk();

    $superAdmin = adminUser();

    $this->actingAs($admin)
        ->delete(route('users.destroy', $superAdmin))
        ->assertForbidden();
});
