<?php

namespace App\Mcp;

/** Small helpers for the JSON Schema of tool inputs. */
class Schema
{
    public static function string(string $description, ?int $maxLength = null): array
    {
        return array_filter(['type' => 'string', 'description' => $description, 'maxLength' => $maxLength]);
    }

    public static function int(string $description, ?int $min = null, ?int $max = null): array
    {
        return array_filter(['type' => 'integer', 'description' => $description, 'minimum' => $min, 'maximum' => $max], fn ($v) => $v !== null);
    }

    public static function number(string $description): array
    {
        return ['type' => 'number', 'description' => $description];
    }

    public static function bool(string $description): array
    {
        return ['type' => 'boolean', 'description' => $description];
    }

    /** @param  array<int|string, string>|list<string>  $values */
    public static function enum(array $values, string $description): array
    {
        return ['type' => 'string', 'enum' => array_values(array_map('strval', $values)), 'description' => $description];
    }

    public static function list(array $items, string $description, ?int $maxItems = null): array
    {
        return array_filter(['type' => 'array', 'items' => $items, 'description' => $description, 'maxItems' => $maxItems]);
    }

    /** @param  array<string, array>  $properties */
    public static function object(array $properties, string $description = '', array $required = []): array
    {
        return array_filter(['type' => 'object', 'properties' => $properties, 'required' => $required, 'description' => $description]);
    }

    public static function ids(string $description, ?int $maxItems = null): array
    {
        return self::list(['type' => 'integer'], $description, $maxItems);
    }

    /** A record id, or (where the record has one) its slug / reference. */
    public static function ref(string $description): array
    {
        return ['type' => ['integer', 'string'], 'description' => $description];
    }

    public static function file(string $description): array
    {
        return self::string($description.' Give an https:// link, a data: URI (data:image/png;base64,…) or plain base64.');
    }

    public static function faqs(string $description = 'Questions and answers; the list you send replaces the current one.'): array
    {
        return self::list(self::object(['q' => self::string('Question'), 'a' => self::string('Answer')], '', ['q', 'a']), $description);
    }

    public static function page(): array
    {
        return self::int('Page number (default 1)', 1);
    }

    /** SEO panel shared by products, collections, pages and blog posts. */
    public static function seo(): array
    {
        return [
            'focus_keyword' => self::string('SEO focus keyword', 120),
            'canonical_url' => self::string('Canonical address: a full https:// URL or a path starting with /', 500),
            'noindex' => self::bool('Keep this page out of search engines'),
            'og_image' => self::file('Social share image, 1200 × 630 px (at least 600 × 315).'),
            'remove_og_image' => self::bool('Remove the current share image'),
        ];
    }
}
