<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Redirect extends Model
{
    protected $fillable = ['from_path', 'to_url', 'hits', 'last_hit_at'];

    protected function casts(): array
    {
        return ['last_hit_at' => 'datetime', 'hits' => 'integer'];
    }

    /**
     * "https://old-domain.com/Product/Abc/?x=1" → "/product/abc?x=1".
     * Matching ignores case, the domain and a trailing slash.
     */
    public static function normalize(string $path): string
    {
        $path = trim($path);
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $path) || str_starts_with($path, '//')) {
            $parts = parse_url($path) ?: [];
            $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
        }
        [$p, $q] = array_pad(explode('?', $path, 2), 2, null);
        $p = '/'.trim(rawurldecode($p), '/');

        return mb_strtolower($p.($q !== null && $q !== '' ? '?'.$q : ''));
    }

    /** The target as an absolute URL; relative targets are on this site. */
    public function target(): string
    {
        return preg_match('#^https?://#i', $this->to_url) ? $this->to_url : url('/'.ltrim($this->to_url, '/'));
    }

    /** Finds the redirect for a request that would otherwise be a 404 (full path with query first, then path alone). */
    public static function forRequest(Request $request): ?self
    {
        $path = '/'.ltrim($request->path(), '/');
        $query = $request->getQueryString();
        $candidates = array_unique(array_filter([
            $query ? self::normalize($path.'?'.$query) : null,
            self::normalize($path),
        ]));

        return self::whereIn('from_path', $candidates)->get()
            ->sortBy(fn ($r) => array_search($r->from_path, $candidates))
            ->first();
    }
}
