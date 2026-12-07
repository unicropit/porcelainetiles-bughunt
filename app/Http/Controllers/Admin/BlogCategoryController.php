<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Blog categories: name, address, intro, SEO and the tile collection whose products appear with their posts. */
class BlogCategoryController extends Controller
{
    public function index()
    {
        return view('admin.blog-categories.index', ['categories' => BlogCategory::withCount('posts')->with('productCategory:id,name')->orderBy('name')->get()]);
    }

    public function edit(BlogCategory $blogCategory)
    {
        return view('admin.blog-categories.form', ['category' => $blogCategory, 'collections' => Category::ordered()->pluck('name', 'id')]);
    }

    public function update(Request $request, BlogCategory $blogCategory)
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => ['required', 'string', 'max:150', Rule::unique('blog_categories', 'slug')->ignore($blogCategory)],
            'category_id' => 'nullable|exists:categories,id',
            'intro' => 'nullable|string|max:600',
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:300',
        ]);
        $blogCategory->update($data);

        return redirect()->route('admin.blog-categories.index')->with('status', 'Category saved.');
    }
}
