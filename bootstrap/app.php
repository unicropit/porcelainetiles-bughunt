<?php

use App\Http\Middleware\AutoUpdate;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\TrackVisit;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ErrorAlert;
use App\Support\Redirects;
use App\Support\Tracker;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // The installer runs before APP_KEY exists, so it must stay outside
            // the "web" group (cookies, sessions and CSRF all need the key).
            Route::middleware([])->group(base_path('routes/install.php'));
            // AI assistant connector: token-authenticated, stateless (see McpController).
            Route::middleware([])->group(base_path('routes/mcp.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->prepend(EnsureInstalled::class);
        $middleware->append(AutoUpdate::class);
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->web(append: [SecurityHeaders::class, TrackVisit::class]);
        // Beacon posts from the tracker script carry no CSRF token (they can only annotate the sender's own visits).
        $middleware->validateCsrfTokens(except: ['t']);
        // Set by the consent banner in the browser, so it isn't encrypted.
        $middleware->encryptCookies(except: [Tracker::CONSENT_COOKIE, \App\Support\CustomerSession::CONTACT_COOKIE, '_ga', '_fbp', '_fbc']); // last three: set by GA / Meta in the browser
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Old-website addresses: a 404 that matches Admin → Redirects becomes a 301.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return Redirects::respond($request);
        });
        // Email the address in Settings → Backups & alerts (throttled; normal logging still happens).
        $exceptions->report(function (Throwable $e) {
            ErrorAlert::notify($e);
        });
    })->create();

// Hostinger serves the repository root, so public assets live next to index.php.
$app->usePublicPath($app->basePath());

return $app;
