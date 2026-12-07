<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    use \App\Models\Concerns\RedirectsOnSlugChange;

    /** Root addresses that belong to other parts of the site (never a page or city page). */
    public const RESERVED_SLUGS = [
        'admin', 'install', 'products', 'product', 'category', 'contact', 'enquiry-cart', 'enquiry', 'callback', 'newsletter', 'thank-you', 'blogs', 'blog',
        'search', 'sitemap', 'robots', 'quote', 'l', 't', 'up', 'assets', 'uploads', 'llms', 'login', 'logout', 'account',
        'inquiry', 'get-offers', 'callback-request', 'business-inquiry', 'unsubscribe', 'cities', 'mcp',
    ];

    protected $fillable = [
        'blog_category_id', 'title', 'slug', 'excerpt', 'body', 'image', 'image_alt', 'meta_title', 'meta_description',
        'tags', 'author', 'is_published', 'published_at', 'legacy_id', 'blog_author_id', 'key_takeaways', 'faqs',
        'related_product_ids', 'sidebar_blocks', 'form_positions', 'whatsapp_message', 'focus_keyword',
    ];

    public const SIDEBAR_BLOCKS = [
        'inquiry' => 'Inquiry box',
        'whatsapp' => 'WhatsApp button',
        'products' => 'Product cards',
        'lead' => 'Quick callback form',
        'popular' => 'Popular articles',
        'search' => 'Search the blog',
    ];

    public const FORM_POSITIONS = ['top' => 'After the introduction', 'middle' => 'In the middle', 'bottom' => 'At the end'];

    protected function casts(): array
    {
        return ['body' => \App\Casts\SafeHtml::class, 'tags' => 'array', 'is_published' => 'boolean', 'published_at' => 'datetime',
            'key_takeaways' => 'array', 'faqs' => 'array', 'related_product_ids' => 'array', 'sidebar_blocks' => 'array', 'form_positions' => 'array', 'noindex' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function blogAuthor(): BelongsTo
    {
        return $this->belongsTo(BlogAuthor::class, 'blog_author_id');
    }

    public function revisions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BlogRevision::class)->latest('id');
    }

    /** Draft, scheduled or published — for the admin list. */
    public function status(): string
    {
        return match (true) {
            ! $this->is_published => 'draft',
            $this->published_at && $this->published_at->isFuture() => 'scheduled',
            default => 'published',
        };
    }

    public static function tagSlug(string $tag): string
    {
        return \Illuminate\Support\Str::slug($tag);
    }

    /** @return list<array{q: string, a: string}> */
    public function faqList(): array
    {
        return array_values(array_filter((array) $this->faqs, fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null)));
    }

    public function sidebar(): array
    {
        return $this->sidebar_blocks ?? ['inquiry', 'whatsapp', 'products', 'popular'];
    }

    public function formsAt(): array
    {
        return $this->form_positions ?? ['bottom'];
    }

    /**
     * Body with ids on the headings, and the table of contents built from them (h2, with h3 below).
     *
     * @return array{0: string, 1: list<array{id: string, text: string, level: int}>}
     */
    public function bodyWithToc(): array
    {
        $toc = [];
        $used = [];
        $html = preg_replace_callback('/<h([23])([^>]*)>(.*?)<\/h\1>/is', function ($m) use (&$toc, &$used) {
            $text = trim(html_entity_decode(strip_tags($m[3])));
            if (preg_match('/\bid="([^"]+)"/', $m[2], $idm)) {
                $id = $idm[1];
                $attrs = $m[2];
            } else {
                $base = Str::slug($text) ?: 'section';
                $id = $base;
                for ($n = 2; isset($used[$id]); $n++) {
                    $id = $base.'-'.$n;
                }
                $attrs = $m[2].' id="'.$id.'"';
            }
            $used[$id] = true;
            $toc[] = ['id' => $id, 'text' => $text, 'level' => (int) $m[1]];

            return '<h'.$m[1].$attrs.'>'.$m[3].'</h'.$m[1].'>';
        }, (string) $this->body);

        return [$html, $toc];
    }

    /**
     * Splits the body for the inline forms: [intro (up to the first h2), first half, second half].
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public static function splitBody(string $html): array
    {
        $parts = preg_split('/(?=<h2[\s>])/i', $html);
        $intro = array_shift($parts) ?? '';
        $half = (int) ceil(count($parts) / 2);

        return [$intro, implode('', array_slice($parts, 0, $half)), implode('', array_slice($parts, $half))];
    }

    /** Product cards for the post: picked by hand, else from the linked tile collection, else the ones it mentions. */
    public function productCards(int $limit = 4): \Illuminate\Support\Collection
    {
        $with = ['category:id,name,slug,icon', 'variants:id,product_id,label'];
        $ids = array_values(array_filter(array_map('intval', (array) $this->related_product_ids)));
        if ($ids) {
            return Product::visible()->with($with)->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->take($limit)->values();
        }
        if ($categoryId = $this->category?->category_id) {
            return Product::visible()->with($with)->where('category_id', $categoryId)->orderByDesc('is_featured')->orderByDesc('rec_score')->orderBy('sort')->limit($limit)->get();
        }

        $text = mb_strtolower(strip_tags((string) $this->body).' '.$this->title);

        return Product::visible()->with($with)->get()
            ->filter(fn (Product $p) => collect([$p->name, $p->brand_name])->filter(fn ($n) => $n && mb_strlen($n) >= 4)
                ->contains(fn ($n) => preg_match('/(?<![\p{L}\p{N}])'.preg_quote(mb_strtolower($n), '/').'(?![\p{L}\p{N}])/u', $text)))
            ->take($limit)->values();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function url(): string
    {
        return route('blog.show', $this->slug);
    }

    public function wasUpdated(): bool
    {
        return $this->published_at && $this->updated_at && $this->updated_at->gt($this->published_at->copy()->addDay());
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Product::assetUrl($this->image) : null;
    }

    public function summary(int $limit = 160): string
    {
        $text = $this->excerpt ?: strip_tags((string) $this->body);

        return Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode($text))), $limit);
    }

    /** Rough reading time, for the post header. */
    public function readingMinutes(): int
    {
        return max(1, (int) round(str_word_count(strip_tags((string) $this->body)) / 200));
    }

    public static function uniqueSlug(string $text, ?int $ignoreId = null): string
    {
        $base = Str::slug($text) ?: 'post';
        if (in_array($base, self::RESERVED_SLUGS, true)) {
            $base .= '-post';
        }
        $slug = $base;
        $n = 2;
        while (self::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
