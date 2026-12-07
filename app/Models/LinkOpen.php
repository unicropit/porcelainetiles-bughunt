<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkOpen extends Model
{
    public $timestamps = false;

    protected $fillable = ['tracked_link_id', 'visitor_id', 'new_device', 'expired', 'device', 'browser', 'os', 'opened_at'];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'new_device' => 'boolean', 'expired' => 'boolean'];
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(TrackedLink::class, 'tracked_link_id');
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }
}
