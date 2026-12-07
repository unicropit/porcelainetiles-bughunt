<?php

namespace App\Mcp;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Turns models and report data into plain JSON for the assistant. */
class Present
{
    /** Columns never handed out. */
    private const HIDDEN = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'ip_hash', 'token_hash'];

    /** A model with its own columns (casts applied) plus the extra values given. */
    public static function model(?Model $model, array $extra = [], array $except = []): ?array
    {
        if (! $model) {
            return null;
        }
        $data = collect($model->attributesToArray())->except([...self::HIDDEN, ...$except])->all();

        return self::plain(array_merge($data, $extra));
    }

    /** id + a readable name, for lists and nested references. */
    public static function brief(?Model $model): ?array
    {
        if (! $model) {
            return null;
        }

        return array_filter(
            $model->only(['id', 'reference', 'number', 'name', 'title', 'headline', 'keyword', 'company', 'slug', 'email', 'status']),
            fn ($v) => $v !== null && $v !== '',
        );
    }

    /** Paginated list: the items (mapped) and where you are. */
    public static function page(LengthAwarePaginator $page, callable $map): array
    {
        return [
            'items' => collect($page->items())->map($map)->values()->all(),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ];
    }

    /** Recursively converts collections, models and dates. */
    public static function plain(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Model => self::brief($value),
            $value instanceof Collection => $value->map(fn ($v) => self::plain($v))->all(),
            $value instanceof DateTimeInterface => $value->format(DATE_ATOM),
            $value instanceof BackedEnum => $value->value,
            is_array($value) => array_map(fn ($v) => self::plain($v), $value),
            is_object($value) && method_exists($value, 'toArray') => self::plain($value->toArray()),
            is_object($value) => self::plain(get_object_vars($value)),
            default => $value,
        };
    }

    /** Public address for a stored path under uploads/ or assets/. */
    public static function asset(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : url($path);
    }
}
