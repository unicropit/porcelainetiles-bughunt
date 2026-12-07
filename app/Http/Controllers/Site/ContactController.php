<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show(Request $request)
    {
        // "Get a quote" on a product page links here with ?product=slug.
        $product = $request->filled('product')
            ? Product::visible()->where('slug', (string) $request->query('product'))->first()
            : null;

        return view('site.contact', ['product' => $product]);
    }

    /** Dedicated Callback Request page (for links and ads; the menu-bar pop-up is the usual way). */
    public function callbackPage()
    {
        return view('site.callback');
    }
}
