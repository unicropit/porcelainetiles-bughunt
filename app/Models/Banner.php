<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Home page hero / campaign slide (requirements 3). campaign_id null = default banner. */
class Banner extends Model
{
    protected $fillable = [
        'campaign_id', 'eyebrow', 'headline', 'text', 'offer', 'cta_label', 'cta_url', 'cta2_label', 'cta2_url',
        'image_desktop', 'image_mobile', 'image_alt', 'video_url', 'product_ids', 'theme', 'sort', 'is_active',
    ];

    protected function casts(): array
    {
        return ['product_ids' => 'array', 'is_active' => 'boolean', 'sort' => 'integer'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function products()
    {
        $ids = array_values(array_filter(array_map('intval', (array) $this->product_ids)));

        return $ids ? Product::visible()->whereIn('id', $ids)->with(['category:id,name,slug', 'variants:id,product_id,label'])->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values() : collect();
    }

    public function videoEmbed(): ?array
    {
        return (new Product(['video_url' => $this->video_url]))->videoEmbed();
    }
}
