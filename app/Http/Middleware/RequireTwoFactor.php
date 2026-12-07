<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Team members who must use two-factor sign-in (Settings → Security) but haven't
 * set it up yet can only reach their profile until they do (requirements 19.3).
 */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasTwoFactor() && $user->mustUseTwoFactor()
            && ! $request->routeIs('admin.profile.*', 'admin.logout')) {
            return redirect()->to(route('admin.profile.edit').'#two-factor')
                ->with('status', 'Please set up two-factor sign-in first. It takes a minute and keeps the admin panel safe.');
        }

        return $next($request);
    }
}
