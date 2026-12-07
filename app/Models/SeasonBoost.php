<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Season / festival calendar for recommendations (requirements 18.2), e.g. Diwali renovation season. */
class SeasonBoost extends Model
{
    protected $fillable = ['name', 'starts_md', 'ends_md', 'regions', 'category_ids', 'product_ids', 'boost', 'is_active'];

    protected function casts(): array
    {
        return ['regions' => 'array', 'category_ids' => 'array', 'product_ids' => 'array', 'boost' => 'float', 'is_active' => 'boolean'];
    }

    /** Running today (handles windows that cross the new year, e.g. 12-15 → 01-15). */
    public function isOn(?\Carbon\CarbonInterface $date = null): bool
    {
        $md = ($date ?? now())->format('m-d');

        return $this->starts_md <= $this->ends_md
            ? $md >= $this->starts_md && $md <= $this->ends_md
            : $md >= $this->starts_md || $md <= $this->ends_md;
    }

    public function appliesTo(?string $state, ?string $country): bool
    {
        $regions = array_map('strtolower', (array) $this->regions);

        return ! $regions || in_array(strtolower((string) $state), $regions, true) || in_array(strtolower((string) $country), $regions, true);
    }
}
