<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use \App\Models\Concerns\RedirectsOnSlugChange;

    protected $fillable = ['slug', 'title', 'meta_title', 'meta_description', 'body', 'is_published', 'whatsapp_message'];

    protected function casts(): array
    {
        return ['body' => \App\Casts\SafeHtml::class, 'is_published' => 'boolean'];
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function url(): string
    {
        return route('page', $this->slug);
    }
}
