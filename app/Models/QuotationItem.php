<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['quotation_id', 'product_id', 'description', 'pack', 'hsn', 'quantity', 'unit', 'unit_price', 'gst_percent', 'amount', 'sort'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'unit_price' => 'float', 'gst_percent' => 'float', 'amount' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
