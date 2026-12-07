<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** City master list for the multi-city pages (requirements 22.2). */
class City extends Model
{
    protected $fillable = ['name', 'slug', 'state', 'country', 'is_active', 'is_featured', 'noindex', 'nearby', 'areas', 'phone', 'delivery_time', 'intro', 'faqs', 'image', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_featured' => 'boolean', 'noindex' => 'boolean', 'nearby' => 'array', 'faqs' => 'array', 'sort' => 'integer'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('name');
    }

    public function scopeFooter(Builder $query): Builder
    {
        return $query->active()->where('is_featured', true)->limit(16);
    }

    /** All tile collections available in this city. */
    public function hubUrl(): string
    {
        return route('cities.show', $this->slug);
    }

    public function pageUrl(CityTemplate $template): string
    {
        return url('/'.$template->slug.'-supplier-in-'.$this->slug);
    }

    /** @return \Illuminate\Support\Collection<int, City> */
    public function nearbyCities()
    {
        $slugs = array_values(array_filter((array) $this->nearby));

        return $slugs ? self::active()->whereIn('slug', $slugs)->get() : collect();
    }

    /** @return list<array{q: string, a: string}> */
    public function faqList(): array
    {
        return array_values(array_filter((array) $this->faqs, fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null)));
    }

    /** 301 for an address that changed (city or template renamed). */
    public static function addRedirectFor(string $from, string $to): void
    {
        rescue(function () use ($from, $to) {
            \App\Models\Redirect::updateOrCreate(['from_path' => \App\Models\Redirect::normalize($from)], ['to_url' => $to]);
            \App\Models\Redirect::where('to_url', $from)->update(['to_url' => $to]);
            \App\Models\Redirect::where('from_path', \App\Models\Redirect::normalize($to))->delete();
        }, report: false);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Product::assetUrl($this->image) : null;
    }
}
