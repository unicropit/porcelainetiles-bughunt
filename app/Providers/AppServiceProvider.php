<?php

namespace App\Providers;

use App\Models\Category;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{

    public function register(): void
    {
        $this->app->scoped(Settings::class);
    }

    /**
     * Active categories with their visible product counts, loaded once per request.
     */
    private function menuCategories(): Collection
    {
        $attributes = request()->attributes;

        if (! $attributes->has('menu_categories')) {
            $attributes->set('menu_categories', rescue(
                fn () => Category::active()->ordered()
                    ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                    ->get(),
                // Tables missing (fresh install, or database update not run yet).
                fn () => new Collection,
                report: false,
            ));
        }

        return $attributes->get('menu_categories');
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');

        // Uptime monitors call /up: fail it when the database is unreachable, not only when PHP is down.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('select 1'));

        // Public forms: 6 submissions a minute per visitor.
        RateLimiter::for('leads', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));

        View::composer(['layouts.*', 'site.*', 'admin.*', 'errors::*', 'errors.*', 'partials.*', 'components.*', 'quote.*', 'mail.*'], function ($view) {
            $view->with('settings', app(Settings::class));
            $view->with('categories', $this->menuCategories());
        });
    }
}
