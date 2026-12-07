<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Admin → Campaigns (requirements 7): what special content is shown, to whom, where and when. */
class Campaign extends Model
{
    public const AUDIENCES = [
        'new' => 'New visitors',
        'returning' => 'Returning visitors',
        'customer' => 'Registered customers',
        'business' => 'Business buyers (dealer, builder, contractor…)',
    ];

    public const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun'];

    protected $fillable = [
        'name', 'is_active', 'priority', 'starts_at', 'ends_at', 'countries', 'states', 'cities', 'audience', 'days',
        'time_from', 'time_to', 'offer_text', 'recommended_product_ids', 'lead_banner_text',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean', 'priority' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime',
            'countries' => 'array', 'states' => 'array', 'cities' => 'array', 'audience' => 'array', 'days' => 'array',
            'recommended_product_ids' => 'array',
        ];
    }

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class)->orderBy('sort')->orderBy('id');
    }

    /** @return list<int> */
    public function recommendedIds(): array
    {
        return array_slice(array_values(array_filter(array_map('intval', (array) $this->recommended_product_ids))), 0, 4);
    }

    public function statusLabel(): string
    {
        return match (true) {
            ! $this->is_active => 'Off',
            $this->starts_at && $this->starts_at->isFuture() => 'Scheduled',
            $this->ends_at && $this->ends_at->isPast() => 'Ended',
            default => 'Running',
        };
    }
}
