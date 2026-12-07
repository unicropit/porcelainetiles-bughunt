<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Visit extends Model
{
    protected $fillable = [
        'visitor_id', 'started_at', 'last_activity_at', 'pageviews', 'landing_url', 'referrer', 'source',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'device', 'browser', 'os', 'ip_hash',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'last_activity_at' => 'datetime'];
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class)->orderBy('created_at')->orderBy('id');
    }

    public function durationSeconds(): int
    {
        return max(0, (int) $this->started_at->diffInSeconds($this->last_activity_at));
    }
}
