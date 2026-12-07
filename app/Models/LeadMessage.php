<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Inquiry conversation between the customer (dashboard) and the sales team (admin). */
class LeadMessage extends Model
{
    protected $fillable = ['lead_id', 'customer_id', 'user_id', 'author', 'body', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fromStaff(): bool
    {
        return $this->author === 'staff';
    }
}
