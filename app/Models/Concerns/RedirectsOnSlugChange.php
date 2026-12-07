<?php

namespace App\Models\Concerns;

use App\Models\Redirect;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatic 301 when an address changes (requirements 20.2): saving a new slug (or moving a product to
 * another collection) adds a redirect from the old path, and older redirects are pointed at the new
 * path so there are never chains.
 */
trait RedirectsOnSlugChange
{
    /** @var array<int|string, string> */
    protected static array $oldPaths = [];

    public static function bootRedirectsOnSlugChange(): void
    {
        static::updating(function (Model $model) {
            if ($model->isDirty(static::slugDependencies())) {
                $old = (clone $model)->setRawAttributes($model->getOriginal());
                $old->unsetRelations();
                static::$oldPaths[static::class.':'.$model->getKey()] = (string) parse_url($old->url(), PHP_URL_PATH);
            }
        });

        static::updated(function (Model $model) {
            $key = static::class.':'.$model->getKey();
            if (! isset(static::$oldPaths[$key])) {
                return;
            }
            $model->unsetRelations();
            static::addRedirect(static::$oldPaths[$key], (string) parse_url($model->url(), PHP_URL_PATH));
            unset(static::$oldPaths[$key]);
        });
    }

    /** @return list<string> columns that change the public address */
    protected static function slugDependencies(): array
    {
        return ['slug'];
    }

    public static function addRedirect(string $from, string $to): void
    {
        $from = Redirect::normalize($from);
        $to = '/'.ltrim($to, '/');
        if ($from === Redirect::normalize($to) || $from === '/') {
            return;
        }

        rescue(function () use ($from, $to) {
            Redirect::updateOrCreate(['from_path' => $from], ['to_url' => $to]);
            // Anything that pointed at the old address now goes straight to the new one.
            Redirect::where('to_url', $from)->update(['to_url' => $to]);
            // Someone re-used the new address as a redirect source earlier: the page wins.
            Redirect::where('from_path', Redirect::normalize($to))->delete();
        }, report: false);
    }
}
