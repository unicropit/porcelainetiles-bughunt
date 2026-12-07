<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TrackedLink extends Model
{
    public const CHANNELS = [
        'whatsapp' => 'WhatsApp',
        'sms' => 'SMS',
        'email' => 'Email',
        'other' => 'Other / copy link',
    ];

    protected $fillable = [
        'code', 'customer_id', 'lead_id', 'product_id', 'created_by', 'target_path', 'label', 'channel', 'note',
        'expires_at', 'opens_count', 'first_opened_at', 'last_opened_at',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'first_opened_at' => 'datetime', 'last_opened_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function opens(): HasMany
    {
        return $this->hasMany(LinkOpen::class)->latest('opened_at');
    }

    /**
     * 8 random letters/digits (62^8 combinations), so links can't be guessed or enumerated.
     */
    public static function newCode(): string
    {
        do {
            $code = Str::random(8);
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function url(): string
    {
        return route('link.open', $this->code);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? ucfirst($this->channel);
    }

    /**
     * Ready-to-send message for this link.
     */
    public function message(string $template): string
    {
        return strtr($template, [
            '{name}' => $this->customer?->name ? Str::before($this->customer->name, ' ') : 'there',
            '{product}' => $this->label,
            '{link}' => $this->url(),
        ]);
    }

    /**
     * One-tap send URLs for the customer's own phone / email.
     *
     * @return array<string, string>
     */
    public function shareUrls(string $message): array
    {
        $key = $this->customer?->phone_key;
        $phone = $key ? (strlen($key) === 10 ? '91'.$key : $key) : null;
        $urls = [
            'whatsapp' => 'https://wa.me/'.($phone ?? '').'?text='.rawurlencode($message),
            'sms' => 'sms:'.($phone ? '+'.$phone : '').'?body='.rawurlencode($message),
        ];

        if ($this->customer?->email) {
            $urls['email'] = 'mailto:'.$this->customer->email.'?subject='.rawurlencode($this->label).'&body='.rawurlencode($message);
        } else {
            $urls['email'] = 'mailto:?subject='.rawurlencode($this->label).'&body='.rawurlencode($message);
        }

        return $urls;
    }
}
