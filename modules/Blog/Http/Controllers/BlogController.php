<?php

namespace Modules\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Modules\Blog\Http\Requests\BlogRequest;
use Modules\Blog\Models\Blog;
use Modules\Blog\Models\BlogCategory;

class BlogController extends Controller
{
    public function publicIndex()
    {
        $blogs = Blog::latest()->paginate(30);

        return Inertia::render('storefront/blogs/Index', [
            'blogs' => $blogs,
        ]);
    }

    public function publicShow(string $blog)
    {
        $blog = Blog::where('slug', $blog)->firstOrFail();

        return Inertia::render('storefront/blogs/Show', [
            'blog' => $blog,
            'image_url' => $blog->image_url,
        ]);
    }

    public function index(Request $request)
    {
        $blogs = Blog::query()
            ->with('blog_category:id,title')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('title', 'like', '%'.$request->input('search').'%');
            })
            ->orderBy('title')
            ->paginate(40)
            ->withQueryString();

        return Inertia::render('app/blogs/Index', [
            'blogs' => $blogs,
            'filters' => $request->only('search'),
            'count_blogs' => Blog::count(),
        ]);
    }

    public function create()
    {
        $categories = BlogCategory::orderBy('title')->get();

        return Inertia::render('app/blogs/Create', [
            'categories' => $categories,
        ]);
    }

    public function store(BlogRequest $request)
    {
        DB::transaction(function () use ($request) {
            $validated = $request->validated();

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $filename = uniqid('blog_').'.'.$file->getClientOriginalExtension();
                $file->storeAs('blogs', $filename, 'public');
                $validated['image'] = $filename;
            }

            Blog::create($validated);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Blog added successfully']);

        return redirect()->route('blogs.index');
    }

    public function edit(Blog $blog)
    {
        $categories = BlogCategory::orderBy('title')->get();

        return Inertia::render('app/blogs/Edit', [
            'blog' => $blog,
            'categories' => $categories,
        ]);
    }

    public function update(BlogRequest $request, Blog $blog)
    {
        DB::transaction(function () use ($request, $blog) {
            $validated = $request->validated();

            if ($request->hasFile('image')) {
                if ($blog->image) {
                    Storage::disk('public')->delete("blogs/{$blog->image}");
                }

                $file = $request->file('image');
                $filename = uniqid('blog_').'.'.$file->getClientOriginalExtension();
                $file->storeAs('blogs', $filename, 'public');
                $validated['image'] = $filename;
            }

            $blog->update($validated);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Blog updated successfully']);

        return redirect()->route('blogs.index');
    }

    public function destroy(Request $request, Blog $blog)
    {
        $blog->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'blog deleted successfully']);

        return redirect()->back();
    }
}
