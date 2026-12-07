<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Text template for the city pages of one tile collection (requirements 22.1). */
class CityTemplate extends Model
{
    protected $fillable = ['category_id', 'keyword', 'slug', 'is_active', 'h1', 'meta_title', 'meta_description', 'intros', 'bodies', 'faqs'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'intros' => 'array', 'bodies' => 'array', 'faqs' => 'array'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Hub page: this collection in every city. */
    public function hubUrl(): string
    {
        return url('/'.$this->slug.'-suppliers');
    }
}
