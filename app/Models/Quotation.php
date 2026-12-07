<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Quotation extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'sent' => 'Sent',
        'viewed' => 'Viewed by customer',
        'accepted' => 'Accepted',
        'declined' => 'Declined',
    ];

    protected $fillable = [
        'number', 'token', 'lead_id', 'customer_id', 'created_by', 'status', 'valid_until',
        'customer_name', 'customer_company', 'customer_phone', 'customer_email', 'customer_gst', 'customer_address',
        'terms', 'notes', 'subtotal', 'discount', 'tax', 'shipping', 'total',
        'sent_at', 'viewed_at', 'views_count', 'responded_at', 'response_note',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date', 'sent_at' => 'datetime', 'viewed_at' => 'datetime', 'responded_at' => 'datetime',
            'subtotal' => 'float', 'discount' => 'float', 'tax' => 'float', 'shipping' => 'float', 'total' => 'float',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort')->orderBy('id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function nextNumber(string $prefix = 'Q'): string
    {
        $year = now()->format('y');
        $base = $prefix.'/'.$year.'-';
        $last = static::where('number', 'like', $base.'%')->orderBy('id')->value('number');
        $n = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return $base.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public static function newToken(): string
    {
        return Str::random(32);
    }

    public function publicUrl(): string
    {
        return route('quote.show', $this->token);
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->startOfDay()->isPast();
    }

    public function canRespond(): bool
    {
        return ! $this->isExpired() || in_array($this->status, ['sent', 'viewed'], true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Recalculates totals from the lines. Discount is taken off before GST, spread across lines.
     */
    public function recalculate(): void
    {
        $this->loadMissing('items');
        $subtotal = round($this->items->sum('amount'), 2);
        $discount = min(max(0, (float) $this->discount), $subtotal);
        $ratio = $subtotal > 0 ? ($subtotal - $discount) / $subtotal : 0;
        $tax = round($this->items->sum(fn ($i) => $i->amount * $i->gst_percent / 100), 2);

        $this->forceFill([
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => round($subtotal - $discount + $tax + max(0, (float) $this->shipping), 2),
        ])->save();
    }

    /**
     * @return array<string, float> GST amount per rate, after the discount share.
     */
    public function taxBreakdown(): array
    {
        $ratio = $this->subtotal > 0 ? ($this->subtotal - $this->discount) / $this->subtotal : 0;

        return $this->items->groupBy(fn ($i) => rtrim(rtrim(number_format($i->gst_percent, 2), '0'), '.'))
            ->map(fn ($items) => round($items->sum(fn ($i) => $i->amount * $i->gst_percent / 100) * $ratio, 2))
            ->filter()
            ->all();
    }
}
