<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = [
        'page_view' => 'Viewed page',
        'product_view' => 'Viewed product',
        'category_view' => 'Browsed category',
        'search' => 'Searched',
        'add_to_cart' => 'Added to enquiry cart',
        'inquiry_open' => 'Opened an inquiry',
        'inquiry_step' => 'Answered inquiry questions',
        'inquiry_click' => 'Clicked Inquiry',
        'callback_open' => 'Opened callback request',
        'business_open' => 'Opened business inquiry',
        'banner_click' => 'Clicked a banner',
        'image_click' => 'Zoomed a product image',
        'price_click' => 'Asked for the price',
        'campaign_view' => 'Saw a campaign',
        'calculator_use' => 'Used the tile calculator',
        'whatsapp_click' => 'Clicked WhatsApp',
        'call_click' => 'Clicked call',
        'email_click' => 'Clicked email',
        'quote_click' => 'Clicked get a quote',
        'document_download' => 'Downloaded document',
        'form_start' => 'Started filling a form',
        'lead' => 'Submitted enquiry',
        'link_open' => 'Opened a tracked link',
        'quote_view' => 'Viewed a quotation',
    ];

    /** Events a visitor can report from the browser (the rest are recorded server-side). */
    public const CLIENT_TYPES = ['whatsapp_click', 'call_click', 'email_click', 'quote_click', 'document_download', 'form_start', 'inquiry_click', 'callback_open', 'business_open', 'banner_click', 'image_click', 'price_click', 'calculator_use'];

    protected $fillable = [
        'ref', 'visitor_id', 'visit_id', 'type', 'path', 'title', 'product_id', 'category_id', 'lead_id', 'tracked_link_id',
        'value', 'duration', 'scroll', 'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'duration' => 'integer', 'scroll' => 'integer'];
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function trackedLink(): BelongsTo
    {
        return $this->belongsTo(TrackedLink::class);
    }

    public function label(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }
}
