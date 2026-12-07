<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** The SEO panel fields shared by products, collections, pages, blog posts and city pages (requirements 20.3). */
class SeoFields
{
    public static function rules(): array
    {
        return [
            'focus_keyword' => 'nullable|string|max:120',
            'canonical_url' => ['nullable', 'string', 'max:500', 'regex:/^(https:\/\/[^\s]+|\/[^\s]*)$/'],
            'noindex' => 'nullable|boolean',
            'og_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048|dimensions:min_width=600,min_height=315',
            'remove_og_image' => 'nullable|boolean',
        ];
    }

    /** Validates the panel; call before saving the model so nothing is half saved. */
    public static function validate(Request $request): array
    {
        return $request->validate(self::rules(), [
            'canonical_url.regex' => 'Use a full https:// address or a path starting with /.',
            'og_image.dimensions' => 'The share image should be 1200 × 630 px (at least 600 × 315).',
        ]);
    }

    public static function apply(array $data, Request $request, Model $model, string $dir): void
    {
        $values = [
            'focus_keyword' => $data['focus_keyword'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
            'noindex' => $request->boolean('noindex'),
        ];
        if ($request->boolean('remove_og_image') && $model->og_image) {
            Uploads::delete($model->og_image);
            $values['og_image'] = null;
        }
        if ($request->hasFile('og_image')) {
            Uploads::delete($model->og_image);
            $values['og_image'] = Uploads::store($request->file('og_image'), 'share', (string) ($model->slug ?? 'page'));
        }
        $model->forceFill($values)->saveQuietly();
    }

    /** Canonical for the public page: the admin's own, else none (the layout uses the current URL). */
    public static function canonical(?Model $model): ?string
    {
        $url = $model?->canonical_url;

        return $url ? (str_starts_with($url, '/') ? url($url) : $url) : null;
    }

    public static function ogImage(?Model $model): ?string
    {
        return $model?->og_image ? \App\Models\Product::assetUrl($model->og_image) : null;
    }
}
