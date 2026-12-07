<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MissingPath extends Model
{
    protected $fillable = ['path', 'referrer', 'hits', 'last_hit_at'];

    protected function casts(): array
    {
        return ['last_hit_at' => 'datetime', 'hits' => 'integer'];
    }
}
