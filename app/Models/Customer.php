<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name', 'company', 'phone', 'phone_key', 'email', 'gst_number', 'city', 'state', 'pincode',
        'first_source', 'status', 'score', 'score_updated_at', 'leads_count', 'last_lead_at',
        'country_code', 'verified_at', 'subscribed_at', 'unsubscribed_at', 'last_seen_at',
    ];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return ['last_lead_at' => 'datetime', 'score_updated_at' => 'datetime', 'leads_count' => 'integer', 'score' => 'integer',
            'verified_at' => 'datetime', 'subscribed_at' => 'datetime', 'unsubscribed_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }

    /** Name if we have one, else the contact they gave. */
    public function displayName(): string
    {
        return (string) ($this->name ?: $this->email ?: $this->phone ?: 'Customer #'.$this->id);
    }

    public function links(): HasMany
    {
        return $this->hasMany(TrackedLink::class)->latest();
    }

    public function visitors(): HasMany
    {
        return $this->hasMany(Visitor::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class)->latest('updated_at');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->latest();
    }

    /** Share of the profile filled in (dashboard profile completion indicator). */
    public function completion(): int
    {
        $fields = ['name', 'phone', 'email', 'company', 'city', 'state', 'pincode', 'gst_number'];

        return (int) round(100 * count(array_filter($fields, fn ($f) => filled($this->{$f}))) / count($fields));
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class)->latest();
    }

    /**
     * Digits-only key for matching: the last 10 digits (Indian mobile without +91 / 0).
     */
    public static function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return strlen($digits) >= 8 ? substr($digits, -10) : null;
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
            $q->where('name', 'like', $like)
                ->orWhere('company', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('city', 'like', $like);
            if (strlen($digits) >= 4) {
                $q->orWhere('phone_key', 'like', '%'.substr($digits, -10).'%');
            }
        });
    }

    public function temperature(): string
    {
        return \App\Support\LeadScore::temperature((int) $this->score);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->orderBy('due_at');
    }

    public function location(): string
    {
        return collect([$this->city, $this->state])->filter()->implode(', ');
    }
}
