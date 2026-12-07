<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function index()
    {
        return view('admin.pages.index', ['pages' => Page::orderBy('title')->get()]);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', ['page' => $page]);
    }

    public const FIXED = ['about', 'privacy-policy', 'terms-conditions', 'shipping-policy', 'refund-returns'];

    public function update(Request $request, Page $page)
    {
        $seo = \App\Support\SeoFields::validate($request);
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'slug' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', \Illuminate\Validation\Rule::unique('pages', 'slug')->ignore($page)],
            'whatsapp_message' => 'nullable|string|max:200',
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:300',
            'body' => 'nullable|string|max:100000',
            'is_published' => 'boolean',
        ]);

        $data['is_published'] = $request->boolean('is_published');
        // Legal pages keep their address (footer links); others may be renamed, with an automatic 301.
        if (in_array($page->slug, self::FIXED, true) || empty($data['slug'])) {
            unset($data['slug']);
        }
        $page->update($data);
        \App\Support\SeoFields::apply($seo, $request, $page, 'share');

        return redirect()->route('admin.pages.edit', $page)->with('status', 'Page saved.');
    }
}
