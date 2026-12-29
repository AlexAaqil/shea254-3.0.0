<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Blog\Models\Blog;
use Modules\Blog\Models\BlogCategory;

beforeEach(function () {
    Storage::fake('public');
});

test('admins can manage blog categories', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('blog-categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/blog-categories/Index')
            ->where('count_categories', 0));

    $this->actingAs($admin)
        ->get(route('blog-categories.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/blog-categories/Create'));

    $this->actingAs($admin)
        ->post(route('blog-categories.store'), ['title' => 'Skincare Tips'])
        ->assertRedirect(route('blog-categories.index'));

    $category = BlogCategory::where('title', 'Skincare Tips')->firstOrFail();
    expect($category->slug)->toBe('skincare-tips');

    $this->actingAs($admin)
        ->from(route('blog-categories.create'))
        ->post(route('blog-categories.store'), ['title' => 'Skincare Tips'])
        ->assertSessionHasErrors(['title']);

    $this->actingAs($admin)
        ->from(route('blog-categories.create'))
        ->post(route('blog-categories.store'), [])
        ->assertSessionHasErrors(['title']);

    $this->actingAs($admin)
        ->get(route('blog-categories.edit', $category))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/blog-categories/Edit')
            ->where('blog_category.id', $category->id));

    $this->actingAs($admin)
        ->put(route('blog-categories.update', $category), ['title' => 'Natural Skincare'])
        ->assertRedirect(route('blog-categories.index'));

    $category->refresh();
    expect($category->title)->toBe('Natural Skincare');
    expect($category->slug)->toBe('natural-skincare');

    BlogCategory::create(['title' => 'Other Category', 'slug' => 'other-category']);

    $this->actingAs($admin)
        ->get(route('blog-categories.index', ['search' => 'Natural']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('count_categories', 2)
            ->where('categories.total', 1)
            ->where('categories.data.0.title', 'Natural Skincare'));

    $this->actingAs($admin)
        ->delete(route('blog-categories.destroy', $category))
        ->assertRedirect();

    expect(BlogCategory::find($category->id))->toBeNull();
});

test('admins can create, update and delete blogs with images', function () {
    $admin = adminUser();
    $category = BlogCategory::create(['title' => 'Skincare', 'slug' => 'skincare']);

    $this->actingAs($admin)
        ->get(route('blogs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/blogs/Index')
            ->where('count_blogs', 0));

    $this->actingAs($admin)
        ->get(route('blogs.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/blogs/Create')
            ->has('categories', 1));

    $this->actingAs($admin)
        ->post(route('blogs.store'), [
            'title' => 'Shea Benefits',
            'content' => 'Learn about shea butter.',
            'category_id' => $category->id,
            'image' => UploadedFile::fake()->image('blog.jpg'),
        ])
        ->assertRedirect(route('blogs.index'));

    $blog = Blog::where('title', 'Shea Benefits')->firstOrFail();
    expect($blog->slug)->toBe('shea-benefits');
    expect($blog->category_id)->toBe($category->id);
    expect($blog->image)->not->toBeNull();
    Storage::disk('public')->assertExists('blogs/'.$blog->image);

    $oldImage = $blog->image;

    $this->actingAs($admin)
        ->from(route('blogs.create'))
        ->post(route('blogs.store'), [
            'title' => 'Shea Benefits',
            'content' => 'Duplicate title',
        ])
        ->assertSessionHasErrors(['title']);

    $this->actingAs($admin)
        ->from(route('blogs.create'))
        ->post(route('blogs.store'), [
            'title' => 'Bad Image',
            'content' => 'Content',
            'category_id' => 9999,
            'image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ])
        ->assertSessionHasErrors(['category_id', 'image']);

    $this->actingAs($admin)
        ->from(route('blogs.create'))
        ->post(route('blogs.store'), [])
        ->assertSessionHasErrors(['title', 'content']);

    $this->actingAs($admin)
        ->get(route('blogs.edit', $blog))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/blogs/Edit')
            ->where('blog.id', $blog->id)
            ->has('categories', 1));

    $this->actingAs($admin)
        ->put(route('blogs.update', $blog), [
            'title' => 'Shea Benefits Updated',
            'content' => 'Updated content',
            'category_id' => $category->id,
            'image' => UploadedFile::fake()->image('new-blog.jpg'),
        ])
        ->assertRedirect(route('blogs.index'));

    $blog->refresh();
    expect($blog->title)->toBe('Shea Benefits Updated');
    expect($blog->slug)->toBe('shea-benefits-updated');
    expect($blog->content)->toBe('Updated content');
    expect($blog->image)->not->toBe($oldImage);
    Storage::disk('public')->assertMissing('blogs/'.$oldImage);
    Storage::disk('public')->assertExists('blogs/'.$blog->image);

    $newImage = $blog->image;

    Blog::create([
        'title' => 'Other Post',
        'content' => 'Other content',
    ]);

    $this->actingAs($admin)
        ->get(route('blogs.index', ['search' => 'Updated']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('count_blogs', 2)
            ->where('blogs.total', 1)
            ->where('blogs.data.0.title', 'Shea Benefits Updated'));

    $this->actingAs($admin)
        ->delete(route('blogs.destroy', $blog))
        ->assertRedirect();

    expect(Blog::find($blog->id))->toBeNull();
    Storage::disk('public')->assertMissing('blogs/'.$newImage);
});

test('public blog pages return 404 for unknown slugs', function () {
    $this->get(route('users-blogs-details-page', ['blog' => 'missing-slug']))
        ->assertNotFound();

    $this->get(route('users-blogs-page'))->assertOk();
});

test('customers and cashiers cannot manage blogs', function () {
    $blog = Blog::create(['title' => 'Post', 'content' => 'Content']);
    $category = BlogCategory::create(['title' => 'Category', 'slug' => 'category']);

    foreach ([User::factory()->create(), User::factory()->cashier()->create()] as $user) {
        $this->actingAs($user)
            ->get(route('blogs.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('blogs.store'), ['title' => 'New', 'content' => 'Content'])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('blogs.destroy', $blog))
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('blog-categories.destroy', $category))
            ->assertForbidden();
    }

    expect(Blog::find($blog->id))->not->toBeNull();
    expect(BlogCategory::find($category->id))->not->toBeNull();
});
