<?php

namespace App\Http\Middleware;

use App\Support\CustomerSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Customer dashboard: signed in, and verified before any personal data is shown. */
class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! CustomerSession::current($request)) {
            return redirect()->guest(route('account.login'));
        }

        if (! CustomerSession::verified($request)) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('account.verify');
        }

        return $next($request);
    }
}
