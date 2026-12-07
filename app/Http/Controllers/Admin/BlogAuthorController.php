<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Blog author profiles (requirements 21.3). Use real people and real credentials only. */
class BlogAuthorController extends Controller
{
    public function index()
    {
        return view('admin.blog-authors.index', ['authors' => BlogAuthor::withCount('posts')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.blog-authors.form', ['author' => new BlogAuthor]);
    }

    public function store(Request $request)
    {
        $author = BlogAuthor::create($this->validated($request));
        $this->photo($request, $author);

        return redirect()->route('admin.blog-authors.index')->with('status', "Author “{$author->name}” added.");
    }

    public function edit(BlogAuthor $blogAuthor)
    {
        return view('admin.blog-authors.form', ['author' => $blogAuthor]);
    }

    public function update(Request $request, BlogAuthor $blogAuthor)
    {
        $blogAuthor->update($this->validated($request, $blogAuthor));
        $this->photo($request, $blogAuthor);

        return redirect()->route('admin.blog-authors.index')->with('status', 'Author saved.');
    }

    public function destroy(BlogAuthor $blogAuthor)
    {
        Uploads::delete($blogAuthor->photo);
        $blogAuthor->delete(); // posts keep their text; the author link is cleared

        return redirect()->route('admin.blog-authors.index')->with('status', 'Author deleted.');
    }

    private function validated(Request $request, ?BlogAuthor $author = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        return $request->validate([
            'name' => 'required|string|max:120',
            'slug' => ['required', 'string', 'max:150', Rule::unique('blog_authors', 'slug')->ignore($author)],
            'role' => 'nullable|string|max:150',
            'bio' => 'nullable|string|max:2000',
            'credentials' => 'nullable|string|max:300',
        ]);
    }

    private function photo(Request $request, BlogAuthor $author): void
    {
        $request->validate(['photo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048']);
        if ($request->boolean('remove_photo')) {
            Uploads::delete($author->photo);
            $author->update(['photo' => null]);
        }
        if ($request->hasFile('photo')) {
            Uploads::delete($author->photo);
            $author->update(['photo' => Uploads::store($request->file('photo'), 'authors', $author->slug)]);
        }
    }
}
