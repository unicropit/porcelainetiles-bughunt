<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    public const TYPES = [
        'quote' => 'Quote request',
        'product' => 'Product enquiry',
        'contact' => 'Contact form',
        'business' => 'Business inquiry',
        'banner' => 'Lead banner (offers)',
        'dealer' => 'Dealership / distribution',
        'bulk' => 'Bulk order',
        'callback' => 'Callback request',
        'newsletter' => 'Newsletter',
    ];

    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'quoted' => 'Quoted',
        'won' => 'Won',
        'lost' => 'Lost',
        'spam' => 'Spam',
    ];

    protected $fillable = [
        'reference', 'customer_id', 'visitor_id', 'assigned_to', 'type', 'status', 'spam_reason', 'lost_reason', 'name', 'company', 'business_type', 'phone', 'email', 'gst_number',
        'city', 'state', 'pincode', 'country_code', 'message', 'preferred_time', 'page_url', 'referrer', 'user_agent', 'ip_hash', 'contacted_at',
        'campaign_id', 'details', 'steps_completed',
    ];

    protected function casts(): array
    {
        return ['contacted_at' => 'datetime', 'details' => 'array', 'steps_completed' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(LeadMessage::class)->orderBy('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LeadItem::class);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->orderBy('due_at');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->latest();
    }

    public function notes(): HasMany
    {
        return $this->hasMany(LeadNote::class)->latest();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';
        $digits = preg_replace('/\D+/', '', $term);

        return $query->where(function ($q) use ($like, $digits) {
            $q->where('reference', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('company', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('city', 'like', $like)
                ->orWhereHas('items', fn ($i) => $i->where('product_name', 'like', $like));
            // Phone numbers are stored as typed; match digits via the customer's normalised number.
            if (strlen($digits) >= 4) {
                $q->orWhereHas('customer', fn ($c) => $c->where('phone_key', 'like', '%'.substr($digits, 0, 10).'%'));
            }
        });
    }

    public function location(): string
    {
        return collect([$this->city, $this->state])->filter()->implode(', ');
    }

    public function whatsappUrl(): ?string
    {
        $key = Customer::phoneKey($this->phone);

        return $key ? 'https://wa.me/'.(strlen($key) === 10 ? '91'.$key : $key) : null;
    }
}
