<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Product\Models\ProductReview;

test('home page only exposes paid orders in latest orders', function () {
    $paid = makeOrder(['order_number' => 'ord_PAID']);
    makeOrderDelivery($paid, ['full_name' => 'Paid Customer', 'phone_number' => '254700000001']);
    makePayment($paid, ['status' => 'paid']);

    $unpaid = makeOrder(['order_number' => 'ord_UNPAID']);
    makeOrderDelivery($unpaid);
    makePayment($unpaid, ['status' => 'pending']);

    $this->get(route('home-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/Home')
            ->has('latest_orders', 1)
            ->where('latest_orders.0.order_number', 'ord_PAID'));
});

test('storefront shop and categorized pages handle missing categories', function () {
    $category = makeCategory('Body Oil');
    makeProduct(['title' => 'Visible Oil', 'category_id' => $category->id, 'is_visible' => true]);
    makeProduct(['title' => 'Hidden Oil', 'category_id' => $category->id, 'is_visible' => false]);

    $this->get(route('shop-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/Shop')
            ->where('count_products', 1)
            ->has('products.data', 1));

    $this->get(route('products-categorized-page', ['category' => $category->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/Categorized')
            ->has('products', 1));

    $this->get(route('products-categorized-page', ['category' => 'missing-category']))
        ->assertNotFound();

    $this->get(route('product-details-page', ['slug' => 'missing-product']))
        ->assertNotFound();
});

test('product details page returns meta payload for pixel tracking', function () {
    $product = makeProduct([
        'title' => 'Meta Shea',
        'selling_price' => 1800,
        'discount_price' => 1500,
    ]);

    $this->get(route('product-details-page', ['slug' => $product->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/ProductDetails')
            ->where('meta.value', 1500)
            ->where('meta.content_name', 'Meta Shea')
            ->where('meta.content_ids.0', (string) $product->id));
});

test('customers can submit a review with an image', function () {
    Storage::fake('public');
    $product = makeProduct();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('product-reviews.store', ['product' => $product->slug]), [
            'rating' => 5,
            'review' => 'Lovely product',
            'image' => UploadedFile::fake()->image('review.jpg'),
        ])
        ->assertRedirect(route('shop-page'));

    $review = ProductReview::where('product_id', $product->id)->firstOrFail();
    expect($review->user_id)->toBe($user->id);
    expect($review->rating)->toBe(5);
    expect($review->image)->not->toBeNull();
    Storage::disk('public')->assertExists('reviews/'.$review->image);

    $this->actingAs($user)
        ->get(route('product-reviews.create', ['product' => $product->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/reviews/Create')
            ->where('alreadyReviewed', true));

    $this->actingAs($user)
        ->post(route('product-reviews.store', ['product' => $product->slug]), [
            'rating' => 1,
            'review' => 'Duplicate attempt',
        ])
        ->assertRedirect(route('shop-page'));

    expect(ProductReview::where('product_id', $product->id)->count())->toBe(1);
});

test('review submission validates rating and duplicate reviews are rejected', function () {
    Storage::fake('public');
    $product = makeProduct();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('product-reviews.create', ['product' => $product->slug]))
        ->post(route('product-reviews.store', ['product' => $product->slug]), [
            'rating' => 6,
            'review' => 'Valid review text',
        ])
        ->assertSessionHasErrors(['rating']);

    ProductReview::create([
        'product_id' => $product->id,
        'user_id' => $user->id,
        'rating' => 4,
        'review' => 'Already reviewed',
    ]);

    $this->actingAs($user)
        ->post(route('product-reviews.store', ['product' => $product->slug]), [
            'rating' => 3,
            'review' => 'Second attempt',
        ])
        ->assertRedirect(route('shop-page'));

    expect(ProductReview::where('product_id', $product->id)->count())->toBe(1);
});
