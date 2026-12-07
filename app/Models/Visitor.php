<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Visitor extends Model
{
    protected $fillable = [
        'token', 'customer_id', 'first_seen_at', 'last_seen_at', 'visits_count', 'pageviews_count',
        'first_referrer', 'first_landing', 'first_source', 'device', 'browser', 'os', 'country',
    ];

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function label(): string
    {
        return $this->customer?->name ?? 'Visitor #'.$this->id;
    }
}
