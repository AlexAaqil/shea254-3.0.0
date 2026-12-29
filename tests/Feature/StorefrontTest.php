<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Blog\Models\Blog;
use Modules\Blog\Models\BlogCategory;
use Modules\ContactMessage\Models\Comment;
use Modules\Product\Models\ProductReview;

test('storefront home, about, contact and shop pages render', function () {
    $category = makeCategory();
    makeProduct(['title' => 'Visible Butter', 'category_id' => $category->id, 'featured' => true]);
    makeProduct(['title' => 'Hidden Butter', 'is_visible' => false]);

    $this->get(route('home-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/Home')
            ->has('featured_products', 1)
            ->has('latest_orders'));

    $this->get(route('about-page'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('storefront/About'));
    $this->get(route('contact-page'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('storefront/Contact'));

    $this->get(route('shop-page', ['search' => 'Visible']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/Shop')
            ->where('count_products', 1)
            ->has('products.data', 1)
            ->has('categories', 1));

    $this->get(route('products-categorized-page', ['category' => $category->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/Categorized')
            ->has('products', 1));
});

test('product details page returns product, related products and visible reviews', function () {
    $category = makeCategory();
    $product = makeProduct(['title' => 'Pure Shea', 'category_id' => $category->id, 'selling_price' => 1500]);
    makeProduct(['title' => 'Related Shea', 'category_id' => $category->id]);
    $user = User::factory()->create();

    ProductReview::create([
        'product_id' => $product->id,
        'user_id' => $user->id,
        'rating' => 5,
        'review' => 'Great product',
        'is_visible' => true,
    ]);
    ProductReview::create([
        'product_id' => $product->id,
        'user_id' => User::factory()->create()->id,
        'rating' => 1,
        'review' => 'Hidden review',
        'is_visible' => false,
    ]);

    $this->get(route('product-details-page', ['slug' => $product->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/ProductDetails')
            ->where('product.title', 'Pure Shea')
            ->has('related_products', 1)
            ->has('reviews', 1));
});

test('customers can submit product reviews once', function () {
    Storage::fake('public');
    $product = makeProduct();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('product-reviews.create', ['product' => $product->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/reviews/Create')
            ->where('alreadyReviewed', false));

    $this->actingAs($user)
        ->post(route('product-reviews.store', ['product' => $product->slug]), [
            'rating' => 4,
            'review' => 'Lovely product',
        ])
        ->assertRedirect(route('shop-page'));

    expect($product->product_reviews()->where('user_id', $user->id)->count())->toBe(1);

    $this->actingAs($user)
        ->post(route('product-reviews.store', ['product' => $product->slug]), [
            'rating' => 5,
            'review' => 'Second review',
        ])
        ->assertRedirect(route('shop-page'));

    expect($product->product_reviews()->where('user_id', $user->id)->count())->toBe(1);
});

test('guests cannot review products', function () {
    $product = makeProduct();

    $this->get(route('product-reviews.create', ['product' => $product->slug]))
        ->assertRedirect(route('login'));
});

test('contact form stores messages', function () {
    $response = $this->from(route('contact-page'))->post(route('contact.store'), [
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone_number' => '254712345678',
        'message' => 'Hello there',
    ]);

    $response->assertRedirect(route('contact-page'));
    expect(Comment::count())->toBe(1);
    expect(Comment::first()->email)->toBe('jane@example.com');
});

test('contact form validates input', function () {
    $response = $this->from(route('contact-page'))->post(route('contact.store'), []);

    $response->assertSessionHasErrors(['full_name', 'email', 'phone_number', 'message']);
    expect(Comment::count())->toBe(0);
});

test('public blog pages render published content', function () {
    $category = BlogCategory::create(['title' => 'Skincare', 'slug' => 'skincare']);
    $blog = Blog::create([
        'title' => 'Shea Benefits',
        'content' => 'Learn about shea butter.',
        'category_id' => $category->id,
    ]);

    $this->get(route('users-blogs-page'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/blogs/Index')
            ->has('blogs.data', 1));

    $this->get(route('users-blogs-details-page', ['blog' => $blog->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/blogs/Show')
            ->where('blog.title', 'Shea Benefits'));
});
