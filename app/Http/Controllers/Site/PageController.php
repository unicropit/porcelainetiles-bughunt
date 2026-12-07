<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Page;

class PageController extends Controller
{
    /** Root-level address: a CMS page, a city page, or an old blog address that moved to /blog/{slug}. */
    public function show(string $slug)
    {
        if ($page = Page::published()->where('slug', $slug)->first()) {
            return view('site.page', ['page' => $page]);
        }

        if ($city = CityController::resolve($slug)) {
            return app(CityController::class)->show(request(), $city);
        }

        if (BlogPost::published()->where('slug', $slug)->exists()) {
            return redirect()->route('blog.show', $slug, 301);
        }

        abort(404);
    }
}
