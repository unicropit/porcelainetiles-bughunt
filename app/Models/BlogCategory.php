<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogCategory extends Model
{
    use \App\Models\Concerns\RedirectsOnSlugChange;

    protected $fillable = ['name', 'slug', 'category_id', 'meta_title', 'meta_description', 'intro'];

    /** The tile collection whose products are shown with posts in this category. */
    public function productCategory(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(BlogPost::class);
    }

    public function url(): string
    {
        return route('blog.category', $this->slug);
    }
}
