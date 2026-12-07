<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Earlier versions of a post, saved on every change of the title or text (requirements 21.5). */
class BlogRevision extends Model
{
    public const UPDATED_AT = null;

    public const KEEP = 20;

    protected $fillable = ['blog_post_id', 'user_id', 'title', 'body', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
