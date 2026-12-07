<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Support ticket from the customer dashboard. */
class Ticket extends Model
{
    public const STATUSES = ['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed'];

    public const CATEGORIES = [
        'order' => 'Order / dispatch',
        'quality' => 'Quality or breakage',
        'samples' => 'Samples',
        'documents' => 'Documents / certificates',
        'account' => 'My account',
        'other' => 'Something else',
    ];

    protected $fillable = ['reference', 'customer_id', 'assigned_to', 'subject', 'category', 'status', 'last_reply_at'];

    protected function casts(): array
    {
        return ['last_reply_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
