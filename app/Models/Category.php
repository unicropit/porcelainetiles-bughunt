<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use \App\Models\Concerns\RedirectsOnSlugChange;

    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'icon', 'blurb', 'description', 'image', 'sort', 'is_active', 'meta_title', 'meta_description', 'intro',
    ];

    protected function casts(): array
    {
        return ['description' => \App\Casts\SafeHtml::class, 'is_active' => 'boolean', 'sort' => 'integer'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort')->orderBy('name');
    }

    public function url(): string
    {
        return route('products.category', ['category' => $this->slug]);
    }

    protected static function booted(): void
    {
        // A collection's new address also changes the address of every product in it.
        static::updating(function (Category $category) {
            if ($category->isDirty('slug')) {
                $old = $category->getOriginal('slug');
                $new = $category->slug;
                $category->products()->get(['id', 'slug'])->each(fn ($p) => static::addRedirect("/products/{$old}/{$p->slug}", "/products/{$new}/{$p->slug}"));
            }
        });
    }
}
