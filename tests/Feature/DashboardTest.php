<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Blog\Models\Blog;
use Modules\Blog\Models\BlogCategory;
use Modules\ContactMessage\Models\Comment;
use Modules\Product\Models\ProductReview;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('admins receive the admin dashboard payload', function () {
    $superAdmin = adminUser();
    User::factory()->admin()->create();
    User::factory()->cashier()->create();
    User::factory()->create();

    $category = makeCategory('Body Care');
    $location = makeLocation();
    makeArea($location);
    $blogCategory = BlogCategory::create(['title' => 'Guides', 'slug' => 'guides']);
    Blog::create(['title' => 'Post', 'content' => 'Content', 'category_id' => $blogCategory->id]);
    Comment::create([
        'full_name' => 'Jane',
        'email' => 'jane@example.com',
        'phone_number' => '254712345678',
        'message' => 'Hi',
    ]);

    $product = makeProduct([
        'title' => 'Top Seller',
        'category_id' => $category->id,
        'selling_price' => 2000,
        'buying_price' => 1200,
    ]);

    $order = makeOrder([
        'total_amount' => 2000,
        'discount' => 100,
        'status' => 'paid',
        'user_id' => $superAdmin->id,
    ]);
    makeOrderDelivery($order, ['location' => $location->location_name]);
    makeOrderItem($order, $product, 2);
    makePayment($order, ['status' => 'paid']);

    $monthIndex = now()->month - 1;

    $this->actingAs($superAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('variant', 'admin')
            ->where('dashboard.count_super_admins', 1)
            ->where('dashboard.count_admins', 1)
            ->where('dashboard.count_users', 2)
            ->where('dashboard.count_orders', 1)
            ->where('dashboard.count_products', 1)
            ->where('dashboard.count_product_categories', 1)
            ->where('dashboard.count_delivery_locations', 1)
            ->where('dashboard.count_delivery_areas', 1)
            ->where('dashboard.count_blogs', 1)
            ->where('dashboard.count_blog_categories', 1)
            ->where('dashboard.count_messages', 1)
            ->where('dashboard.gross_sales', 2000)
            ->where('dashboard.net_sales', 1900)
            ->where('dashboard.cost_of_sales', 1200)
            ->where('dashboard.gross_profit', 700)
            ->has('dashboard.sales_data', 12)
            ->where('dashboard.sales_data.'.$monthIndex, 2000)
            ->where('dashboard.locations_labels', [$location->location_name])
            ->where('dashboard.locations_orders', [1])
            ->where('dashboard.top_products.0.name', 'Top Seller')
            ->where('dashboard.top_products.0.sold', 2)
            ->where('dashboard.recent_orders.0.amount', 2000)
            ->where('dashboard.recent_orders.0.order_number', $order->order_number));

    // Regular admins also get the admin dashboard variant.
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('variant', 'admin'));
});

test('cashiers receive the cashier dashboard with period metrics', function () {
    $cashier = User::factory()->cashier()->create();
    $product = makeProduct(['title' => 'Cashier Product', 'selling_price' => 1500, 'buying_price' => 800]);

    $first = makeOrder(['total_amount' => 1500, 'status' => 'paid']);
    makeOrderDelivery($first);
    makeOrderItem($first, $product, 2);
    makePayment($first, ['status' => 'paid']);

    $second = makeOrder(['total_amount' => 500, 'status' => 'payment_pending']);
    makeOrderDelivery($second);

    $this->actingAs($cashier)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('variant', 'cashier')
            ->where('period', 'today')
            ->where('dashboard.orders', 2)
            ->where('dashboard.revenue', 2000)
            ->where('dashboard.units_sold', 2)
            ->has('dashboard.date_range.start')
            ->has('dashboard.date_range.end')
            ->where('dashboard.top_products.0.name', 'Cashier Product')
            ->has('dashboard.recent_orders', 2));

    $this->actingAs($cashier)
        ->get(route('dashboard', ['period' => 'this_month']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('variant', 'cashier')
            ->where('period', 'this_month')
            ->where('dashboard.orders', 2));

    $this->actingAs($cashier)
        ->get(route('dashboard', ['period' => 'yesterday']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('variant', 'cashier')
            ->where('period', 'yesterday')
            ->where('dashboard.orders', 0)
            ->where('dashboard.revenue', 0));
});

test('customers receive the user dashboard scoped to their own activity', function () {
    $customer = User::factory()->create(['email' => 'customer@example.com']);
    $other = User::factory()->create(['email' => 'other@example.com']);

    $product = makeProduct(['title' => 'Reviewed Product']);

    $ownOrder = makeOrder(['user_id' => $customer->id, 'total_amount' => 1200]);
    makeOrderDelivery($ownOrder, ['email' => 'someone@example.com']);
    makePayment($ownOrder, ['status' => 'paid']);

    $emailOrder = makeOrder(['user_id' => null, 'total_amount' => 800]);
    makeOrderDelivery($emailOrder, ['email' => 'customer@example.com']);

    $otherOrder = makeOrder(['user_id' => $other->id]);
    makeOrderDelivery($otherOrder, ['email' => 'other@example.com']);
    makePayment($otherOrder, ['status' => 'paid']);

    ProductReview::create([
        'product_id' => $product->id,
        'user_id' => $customer->id,
        'rating' => 5,
        'review' => 'Great',
    ]);
    ProductReview::create([
        'product_id' => $product->id,
        'user_id' => $other->id,
        'rating' => 4,
        'review' => 'Other review',
    ]);

    $this->actingAs($customer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('variant', 'user')
            ->where('dashboard.count_paid', 1)
            ->where('dashboard.count_unpaid', 1)
            ->where('dashboard.count_reviews', 1)
            ->has('dashboard.orders', 2)
            ->has('dashboard.reviews', 1)
            ->where('dashboard.reviews.0.review', 'Great')
            ->where('dashboard.reviews.0.product.title', 'Reviewed Product'));
});
