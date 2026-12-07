<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductDocument extends Model
{
    protected $fillable = ['product_id', 'title', 'type', 'path'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function url(): string
    {
        return Product::assetUrl($this->path);
    }

    public function typeLabel(): string
    {
        return config('unicrop.document_types.'.$this->type, 'Document');
    }
}
