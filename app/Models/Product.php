<?php

namespace App\Models;

use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use \App\Models\Concerns\RedirectsOnSlugChange;

    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'brand_name', 'slug', 'sku', 'form', 'short_description', 'description', 'composition', 'dosage', 'faqs', 'sections',
        'crops', 'moq', 'price_note', 'image', 'is_featured', 'is_active', 'sort', 'meta_title', 'meta_description',
        'legacy_id', 'legacy_slug', 'focus_keyword', 'canonical_url', 'noindex', 'og_image', 'video_url', 'pin_position',
        'exclude_from_recommendations',
    ];

    protected function casts(): array
    {
        return ['description' => \App\Casts\SafeHtml::class, 'composition' => \App\Casts\SafeHtml::class, 'dosage' => \App\Casts\SafeHtml::class, 'is_featured' => 'boolean', 'is_active' => 'boolean', 'sort' => 'integer', 'faqs' => 'array', 'sections' => 'array',
            'noindex' => 'boolean', 'exclude_from_recommendations' => 'boolean', 'rec_reasons' => 'array', 'pin_position' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProductDocument::class)->orderBy('id');
    }

    /**
     * Products visible on the website: active, in an active category.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('products.is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

        return $query->where(function ($q) use ($like) {
            $q->where('products.name', 'like', $like)
                ->orWhere('products.brand_name', 'like', $like)
                ->orWhere('products.sku', 'like', $like)
                ->orWhere('products.short_description', 'like', $like)
                ->orWhere('products.composition', 'like', $like)
                ->orWhere('products.crops', 'like', $like);
        });
    }

    /** Complete enough to show in top positions and recommendations (requirements 18.4): has an image. */
    public function isComplete(): bool
    {
        return filled($this->image);
    }

    /**
     * What the product page is still missing (Admin → Products → Incomplete).
     *
     * @return list<string>
     */
    public function missing(): array
    {
        $variants = $this->relationLoaded('variants') ? $this->variants->count() : ($this->variants_count ?? $this->variants()->count());

        return array_values(array_filter([
            ! filled($this->image) ? 'main photo' : null,
            ! $variants ? 'sizes' : null,
            ! filled($this->short_description) && ! filled(strip_tags((string) $this->description)) ? 'description' : null,
            ! filled(strip_tags((string) $this->composition)) ? 'specifications' : null,
            ! $this->faqList() ? 'FAQs' : null,
        ]));
    }

    /** Admin filter: products with no photo, no sizes or no text. */
    public function scopeIncomplete(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('image')->orWhere('image', '')->orWhereDoesntHave('variants')
            ->orWhere(fn ($w) => $w->where(fn ($x) => $x->whereNull('short_description')->orWhere('short_description', ''))->where(fn ($x) => $x->whereNull('description')->orWhere('description', ''))));
    }

    /** YouTube / Vimeo / MP4 link as an embeddable source for the gallery. */
    public function videoEmbed(): ?array
    {
        $url = (string) $this->video_url;
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return ['type' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/'.$m[1].'?rel=0', 'thumb' => 'https://i.ytimg.com/vi/'.$m[1].'/hqdefault.jpg'];
        }
        if (preg_match('~vimeo\.com/(\d+)~', $url, $m)) {
            return ['type' => 'iframe', 'src' => 'https://player.vimeo.com/video/'.$m[1], 'thumb' => null];
        }
        if (preg_match('~\.(mp4|webm)(\?.*)?$~i', $url)) {
            return ['type' => 'video', 'src' => self::assetUrl($url), 'thumb' => null];
        }

        return null;
    }

    public function url(): string
    {
        $category = $this->relationLoaded('category') ? $this->category : $this->category()->first(['id', 'slug']);

        return route('products.show', ['category' => $category?->slug ?? 'tiles', 'product' => $this->slug]);
    }

    public function formLabel(): ?string
    {
        return $this->form ? config('unicrop.product_forms.'.$this->form, ucfirst($this->form)) : null;
    }

    public function priceNote(): string
    {
        return $this->price_note ?: app(Settings::class)->get('default_price_note', 'Price on request');
    }

    public function imageUrl(): ?string
    {
        return self::assetUrl($this->image);
    }

    /**
     * Main image first, then the gallery.
     *
     * @return list<array{url: string, alt: string}>
     */
    public function gallery(): array
    {
        $items = [];

        if ($this->image) {
            $items[] = ['url' => self::assetUrl($this->image), 'alt' => $this->name];
        }

        foreach ($this->images as $image) {
            $items[] = ['url' => self::assetUrl($image->path), 'alt' => $image->alt ?: $this->name];
        }

        return $items;
    }

    /**
     * @return list<string>
     */
    public function cropList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->crops))));
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    public function faqList(): array
    {
        return array_values(array_filter((array) $this->faqs, fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null)));
    }

    public function summary(int $limit = 160): string
    {
        $text = $this->short_description ?: strip_tags((string) $this->description);

        return Str::limit(trim(preg_replace('/\s+/', ' ', $text)), $limit);
    }

    public static function assetUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return preg_match('#^https?://#', $path) ? $path : asset($path);
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $slug.'-'.$i++;
        }

        return $slug;
    }

    protected static function slugDependencies(): array
    {
        return ['slug', 'category_id'];
    }
}
