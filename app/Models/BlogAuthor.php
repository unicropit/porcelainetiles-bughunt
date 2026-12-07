<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Blog author profile (requirements 21.3, E-E-A-T): bio, credentials, photo and an author page. */
class BlogAuthor extends Model
{
    protected $fillable = ['name', 'slug', 'role', 'bio', 'credentials', 'photo'];

    public function posts(): HasMany
    {
        return $this->hasMany(BlogPost::class);
    }

    public function url(): string
    {
        return route('blog.author', $this->slug);
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? Product::assetUrl($this->photo) : null;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }
}
