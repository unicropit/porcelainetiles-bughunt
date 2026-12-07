<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends every request to /install until the installer has finished.
 */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Installer::isInstalled() || $request->is('install', 'install/*', 'up')) {
            return $next($request);
        }

        return redirect('/install');
    }
}
