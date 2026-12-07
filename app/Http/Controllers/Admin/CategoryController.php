<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => Category::ordered()->withCount('products')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true, 'icon' => 'leaf', 'sort' => (Category::max('sort') ?? 0) + 10])]);
    }

    public function store(Request $request)
    {
        $seo = \App\Support\SeoFields::validate($request);
        $category = Category::create($this->validated($request));
        $this->handleImage($request, $category);
        \App\Support\SeoFields::apply($seo, $request, $category, 'share');

        return redirect()->route('admin.categories.index')->with('status', "Category “{$category->name}” created.");
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(Request $request, Category $category)
    {
        $seo = \App\Support\SeoFields::validate($request);
        $category->update($this->validated($request, $category));
        $this->handleImage($request, $category);
        \App\Support\SeoFields::apply($seo, $request, $category, 'share');

        return redirect()->route('admin.categories.index')->with('status', "Category “{$category->name}” saved.");
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'Move or delete the products in “'.$category->name.'” first, or hide the category instead.']);
        }

        Uploads::delete($category->image);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => ['required', 'string', 'max:150', Rule::unique('categories', 'slug')->ignore($category)],
            'icon' => ['nullable', Rule::in(config('unicrop.category_icons'))],
            'blurb' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:20000',
            'sort' => 'nullable|integer|min:0|max:100000',
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:300',
            'intro' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        unset($data['image']);
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function handleImage(Request $request, Category $category): void
    {
        if ($request->boolean('remove_image')) {
            Uploads::delete($category->image);
            $category->update(['image' => null]);
        }

        if ($request->hasFile('image')) {
            Uploads::delete($category->image);
            $category->update(['image' => Uploads::store($request->file('image'), 'categories', $category->slug)]);
        }
    }
}
