<?php

namespace Modules\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Blog\Http\Requests\BlogCategoryRequest;
use Modules\Blog\Models\BlogCategory;

class BlogCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = BlogCategory::query()
            ->withCount('blogs')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('title', 'like', '%'.$request->input('search').'%');
            })
            ->orderBy('title')
            ->paginate(40)
            ->withQueryString();

        return Inertia::render('app/blog-categories/Index', [
            'categories' => $categories,
            'filters' => $request->only('search'),
            'count_categories' => BlogCategory::count(),
        ]);
    }

    public function create()
    {
        return Inertia::render('app/blog-categories/Create');
    }

    public function store(BlogCategoryRequest $request)
    {
        BlogCategory::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'category added successfully']);

        return redirect()->route('blog-categories.index');
    }

    public function edit(BlogCategory $blog_category)
    {
        return Inertia::render('app/blog-categories/Edit', [
            'blog_category' => $blog_category,
        ]);
    }

    public function update(BlogCategoryRequest $request, BlogCategory $blog_category)
    {
        $blog_category->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'category updated successfully']);

        return redirect()->route('blog-categories.index');
    }

    public function destroy(Request $request, BlogCategory $blog_category)
    {
        $blog_category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'category deleted successfully']);

        return redirect()->back();
    }
}
