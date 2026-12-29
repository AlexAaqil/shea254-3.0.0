<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Product\Models\Product;
use Modules\Product\Models\ProductCategory;
use Modules\Product\Models\ProductImage;
use Modules\Product\Models\ProductMeasurement;
use Modules\Product\Models\ProductReview;

function adminProductPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'New Shea Butter',
        'buying_price' => 500,
        'selling_price' => 1000,
        'discount_price' => null,
        'stock_count' => 10,
        'safety_stock' => 2,
        'product_measurement' => 250,
        'product_order' => 3,
        'description' => 'Rich shea butter',
        'featured' => true,
        'is_visible' => true,
    ], $overrides);
}

beforeEach(function () {
    Storage::fake('public');
});

test('admins can create a product with images and price tiers', function () {
    $user = adminUser();
    $category = makeCategory('Body Care');
    $measurement = ProductMeasurement::create(['measurement_name' => 'grams']);
    $image = UploadedFile::fake()->image('butter.jpg');

    $this->actingAs($user)
        ->post(route('products.store'), adminProductPayload([
            'category_id' => $category->id,
            'measurement_id' => $measurement->id,
            'price_tiers' => [
                ['min_quantity' => 5, 'price' => 900],
                ['min_quantity' => 10, 'price' => 850],
            ],
            'images' => [$image],
        ]))
        ->assertRedirect(route('products.index'));

    $product = Product::where('title', 'New Shea Butter')->firstOrFail();

    expect($product->slug)->toBe('new-shea-butter');
    expect((float) $product->buying_price)->toBe(500.0);
    expect((float) $product->selling_price)->toBe(1000.0);
    expect($product->stock_count)->toBe(10);
    expect($product->safety_stock)->toBe(2);
    expect($product->category_id)->toBe($category->id);
    expect($product->measurement_id)->toBe($measurement->id);
    expect($product->featured)->toBeTrue();
    expect($product->is_visible)->toBeTrue();
    expect($product->priceTiers)->toHaveCount(2);
    expect($product->product_images)->toHaveCount(1);

    $stored = $product->product_images->first()->image;
    Storage::disk('public')->assertExists($stored);

    $this->actingAs($user)
        ->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/products/Index')
            ->where('count_products', 1)
            ->where('count_featured', 1)
            ->where('count_invisible', 0)
            ->where('count_out_of_stock', 0));
});

test('product creation validates required fields, uniqueness and relations', function () {
    $admin = adminUser();
    makeProduct(['title' => 'Existing Product']);

    $this->actingAs($admin)
        ->from(route('products.create'))
        ->post(route('products.store'), [])
        ->assertSessionHasErrors(['title', 'buying_price', 'selling_price']);

    $this->actingAs($admin)
        ->from(route('products.create'))
        ->post(route('products.store'), adminProductPayload([
            'title' => 'Existing Product',
            'category_id' => 9999,
            'measurement_id' => 9999,
            'price_tiers' => [
                ['min_quantity' => 1, 'price' => 500],
            ],
            'images' => [UploadedFile::fake()->create('document.pdf', 10, 'application/pdf')],
        ]))
        ->assertSessionHasErrors([
            'title',
            'category_id',
            'measurement_id',
            'price_tiers.0.min_quantity',
            'images.0',
        ]);

    expect(Product::where('title', 'Existing Product')->count())->toBe(1);
});

test('admins can update a product, replace tiers and upload more images', function () {
    $admin = adminUser();
    $category = makeCategory();
    $product = makeProduct([
        'title' => 'Old Name',
        'category_id' => $category->id,
        'selling_price' => 1000,
        'buying_price' => 500,
    ]);
    $product->priceTiers()->create(['min_quantity' => 5, 'price' => 900]);

    $this->actingAs($admin)
        ->put(route('products.update', $product), adminProductPayload([
            'title' => 'Fresh Name',
            'category_id' => $category->id,
            'selling_price' => 1200,
            'discount_price' => 1100,
            'price_tiers' => [
                ['min_quantity' => 3, 'price' => 1050],
            ],
            'images' => [UploadedFile::fake()->image('new.jpg')],
        ]))
        ->assertRedirect(route('products.index'));

    $product->refresh();

    expect($product->title)->toBe('Fresh Name');
    expect($product->slug)->toBe('fresh-name');
    expect((float) $product->selling_price)->toBe(1200.0);
    expect((float) $product->discount_price)->toBe(1100.0);
    expect($product->priceTiers)->toHaveCount(1);
    expect($product->priceTiers->first()->min_quantity)->toBe(3);
    expect((float) $product->priceTiers->first()->price)->toBe(1050.0);
    expect($product->product_images)->toHaveCount(1);
    Storage::disk('public')->assertExists($product->product_images->first()->image);
});

test('admins can edit, toggle and delete products', function () {
    $admin = adminUser();
    $category = makeCategory();
    $measurement = ProductMeasurement::create(['measurement_name' => 'ml']);
    $product = makeProduct([
        'category_id' => $category->id,
        'featured' => false,
        'is_visible' => true,
    ]);
    $image = $product->product_images()->create(['image' => 'products/example.jpg']);
    Storage::disk('public')->put('products/example.jpg', 'image-bytes');

    $this->actingAs($admin)
        ->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/products/Edit')
            ->where('product.id', $product->id)
            ->has('categories', 1)
            ->has('measurements', 1));

    $this->actingAs($admin)
        ->patch(route('products.toggle-visibility', $product))
        ->assertRedirect();
    expect($product->fresh()->is_visible)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('products.toggle-featured', $product))
        ->assertRedirect();
    expect($product->fresh()->featured)->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('products.destroy', $product))
        ->assertRedirect();

    expect(Product::find($product->id))->toBeNull();
    expect(ProductImage::find($image->id))->toBeNull();
    Storage::disk('public')->assertMissing('products/example.jpg');
    expect($measurement->id)->not->toBeNull();
});

test('the products index supports search and status filters', function () {
    $admin = adminUser();
    makeProduct(['title' => 'Featured Butter', 'featured' => true, 'is_visible' => true, 'stock_count' => 5]);
    makeProduct(['title' => 'Hidden Lotion', 'featured' => false, 'is_visible' => false, 'stock_count' => 5]);
    makeProduct(['title' => 'Empty Oil', 'featured' => false, 'is_visible' => true, 'stock_count' => 0]);

    $this->actingAs($admin)
        ->get(route('products.index', ['filter' => 'featured']))
        ->assertInertia(fn (Assert $page) => $page->where('count_products', 3)->where('products.total', 1));

    $this->actingAs($admin)
        ->get(route('products.index', ['filter' => 'invisible']))
        ->assertInertia(fn (Assert $page) => $page->where('products.total', 1));

    $this->actingAs($admin)
        ->get(route('products.index', ['filter' => 'out_of_stock']))
        ->assertInertia(fn (Assert $page) => $page->where('products.total', 1));

    $this->actingAs($admin)
        ->get(route('products.index', ['search' => 'Lotion']))
        ->assertInertia(fn (Assert $page) => $page->where('products.total', 1));
});

test('admins can delete product images from disk', function () {
    $admin = adminUser();
    $product = makeProduct();
    $image = $product->product_images()->create(['image' => 'products/delete-me.jpg']);
    Storage::disk('public')->put('products/delete-me.jpg', 'bytes');

    $this->actingAs($admin)
        ->from(route('products.edit', $product))
        ->delete(route('product-images.delete', ['image' => $image->id]))
        ->assertRedirect(route('products.edit', $product));

    expect(ProductImage::find($image->id))->toBeNull();
    Storage::disk('public')->assertMissing('products/delete-me.jpg');
});

test('admins can manage product categories', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('product-categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/product-categories/Index'));

    $this->actingAs($admin)
        ->post(route('product-categories.store'), ['title' => 'Hair Care'])
        ->assertRedirect(route('product-categories.index'));

    $category = ProductCategory::where('title', 'Hair Care')->firstOrFail();
    expect($category->slug)->toBe('hair-care');

    $this->actingAs($admin)
        ->from(route('product-categories.create'))
        ->post(route('product-categories.store'), ['title' => 'Hair Care'])
        ->assertSessionHasErrors(['title']);

    $this->actingAs($admin)
        ->get(route('product-categories.edit', $category))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/product-categories/Edit'));

    $this->actingAs($admin)
        ->put(route('product-categories.update', $category), ['title' => 'Natural Hair'])
        ->assertRedirect(route('product-categories.index'));

    expect($category->fresh()->slug)->toBe('natural-hair');

    $this->actingAs($admin)
        ->get(route('product-categories.index', ['search' => 'Natural']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('count_categories', 1)
            ->where('categories.total', 1));

    $this->actingAs($admin)
        ->delete(route('product-categories.destroy', $category))
        ->assertRedirect();

    expect(ProductCategory::find($category->id))->toBeNull();
});

test('admins can manage product measurements', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('product-measurements.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/product-measurements/Index'));

    $this->actingAs($admin)
        ->post(route('product-measurements.store'), ['measurement_name' => 'grams'])
        ->assertRedirect(route('product-measurements.index'));

    $measurement = ProductMeasurement::where('measurement_name', 'grams')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('product-measurements.create'))
        ->post(route('product-measurements.store'), ['measurement_name' => 'grams'])
        ->assertSessionHasErrors(['measurement_name']);

    $this->actingAs($admin)
        ->get(route('product-measurements.edit', $measurement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/product-measurements/Edit'));

    $this->actingAs($admin)
        ->put(route('product-measurements.update', $measurement), ['measurement_name' => 'kilograms'])
        ->assertRedirect(route('product-measurements.index'));

    expect($measurement->fresh()->measurement_name)->toBe('kilograms');

    $this->actingAs($admin)
        ->get(route('product-measurements.index', ['search' => 'kilo']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('count_measurements', 1)
            ->where('measurements.total', 1));

    $this->actingAs($admin)
        ->delete(route('product-measurements.destroy', $measurement))
        ->assertRedirect();

    expect(ProductMeasurement::find($measurement->id))->toBeNull();
});

test('admins can save and remove product offer discounts', function () {
    $admin = adminUser();
    $first = makeProduct(['title' => 'Offer A', 'selling_price' => 1000, 'discount_price' => 0]);
    $second = makeProduct(['title' => 'Offer B', 'selling_price' => 800, 'discount_price' => 500]);

    $this->actingAs($admin)
        ->get(route('product-offers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/offers/Index')
            ->where('count_products', 2)
            ->where('discounts.'.$first->id, 1000)
            ->where('discounts.'.$second->id, 500));

    $this->actingAs($admin)
        ->put(route('product-offers.save'), [
            'discounts' => [
                $first->id => 750,
                $second->id => 2000,
            ],
        ])
        ->assertRedirect(route('product-offers.index'));

    expect((float) $first->fresh()->discount_price)->toBe(750.0);
    expect((float) $second->fresh()->discount_price)->toBe(800.0);

    $this->actingAs($admin)
        ->put(route('product-offers.save'), [
            'discounts' => [
                $first->id => 700,
            ],
        ])
        ->assertRedirect(route('product-offers.index'));

    expect((float) $first->fresh()->discount_price)->toBe(700.0);

    $this->actingAs($admin)
        ->from(route('product-offers.index'))
        ->put(route('product-offers.save'), ['discounts' => [$first->id => -5]])
        ->assertSessionHasErrors(['discounts.'.$first->id]);

    $this->actingAs($admin)
        ->delete(route('product-offers.remove-all'))
        ->assertRedirect(route('product-offers.index'));

    expect((float) $first->fresh()->discount_price)->toBe(1000.0);
    expect((float) $second->fresh()->discount_price)->toBe(800.0);
});

test('admins can moderate product reviews and customers see only their own reviews', function () {
    $admin = adminUser();
    $customer = User::factory()->create(['first_name' => 'Alice', 'last_name' => 'Njeri']);
    $other = User::factory()->create();
    $product = makeProduct(['title' => 'Review Product']);

    $review = ProductReview::create([
        'product_id' => $product->id,
        'user_id' => $customer->id,
        'rating' => 4,
        'review' => 'Nice product',
        'is_visible' => true,
        'ordering' => 100,
    ]);
    $otherReview = ProductReview::create([
        'product_id' => $product->id,
        'user_id' => $other->id,
        'rating' => 2,
        'review' => 'Other review',
        'is_visible' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('product-reviews.index', ['search' => 'Alice']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/product-reviews/Index')
            ->where('count_reviews', 2)
            ->where('reviews.total', 1));

    $this->actingAs($admin)
        ->get(route('product-reviews.edit', $review))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/product-reviews/Edit'));

    $this->actingAs($admin)
        ->put(route('product-reviews.update', $review), [
            'ordering' => 5,
            'is_visible' => false,
        ])
        ->assertRedirect(route('product-reviews.index'));

    $review->refresh();
    expect($review->ordering)->toBe(5);
    expect($review->is_visible)->toBeFalse();

    $this->actingAs($admin)
        ->from(route('product-reviews.index'))
        ->put(route('product-reviews.update', $review), [])
        ->assertSessionHasErrors(['ordering']);

    $this->actingAs($admin)
        ->delete(route('product-reviews.destroy', $otherReview))
        ->assertRedirect();

    expect(ProductReview::find($otherReview->id))->toBeNull();

    $this->actingAs($customer)
        ->get(route('users-reviews.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('account/Reviews')
            ->where('count_reviews', 1)
            ->where('reviews.0.id', $review->id)
            ->where('reviews.0.product.title', 'Review Product'));
});
