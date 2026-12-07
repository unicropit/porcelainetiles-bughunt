<?php

namespace App\Support;

use App\Models\Product;

/**
 * The long product page, section by section: hero, how it works, in use, stage-by-stage breakdown,
 * key insight, benefits, installation & coverage, downloads.
 * Stored as one JSON column (products.sections); this class defines the fields (admin form)
 * and gives the template tidy lists to loop over.
 */
class ProductSections
{
    /** @return array<string, array{label: string, hint?: string, fields: array<string, array{label: string, type: string}>}> */
    public static function schema(): array
    {
        $pairs = function (string $prefix, int $n, string $what, bool $label = false) {
            $f = [];
            for ($i = 1; $i <= $n; $i++) {
                if ($label) {
                    $f["{$prefix}{$i}_label"] = ['label' => "{$what} {$i} – small label", 'type' => 'text'];
                }
                $f["{$prefix}{$i}_title"] = ['label' => "{$what} {$i} – title", 'type' => 'text'];
                $f["{$prefix}{$i}_desc"] = ['label' => "{$what} {$i} – text", 'type' => 'textarea'];
            }

            return $f;
        };
        $stats = function (string $prefix, int $n) {
            $f = [];
            for ($i = 1; $i <= $n; $i++) {
                $f["{$prefix}{$i}_value"] = ['label' => "Figure {$i} (e.g. ≤ 0.5%)", 'type' => 'text'];
                $f["{$prefix}{$i}_label"] = ['label' => "Figure {$i} – label", 'type' => 'text'];
            }

            return $f;
        };

        return [
            'hero' => ['label' => 'Top of the page', 'hint' => 'Badge above the name, subtitle, intro and three key figures (e.g. size, water absorption, thickness).', 'fields' => [
                'hero_badge' => ['label' => 'Badge above the name', 'type' => 'text'],
                'hero_subtitle' => ['label' => 'Subtitle under the name', 'type' => 'text'],
                'hero_description' => ['label' => 'Intro paragraph', 'type' => 'textarea'],
            ] + $stats('hero_stat', 3) + [
                'hero_badge_left' => ['label' => 'Label on the photo (left)', 'type' => 'text'],
                'hero_badge_right' => ['label' => 'Label on the photo (right)', 'type' => 'text'],
            ]],
            'how' => ['label' => 'How it works', 'fields' => [
                'section_badge' => ['label' => 'Small heading', 'type' => 'text'],
                'section_title' => ['label' => 'Heading', 'type' => 'text'],
                'section_subtitle' => ['label' => 'Intro', 'type' => 'textarea'],
                'ingredient_name' => ['label' => 'Highlight (e.g. technology or material)', 'type' => 'text'],
                'ingredient_desc' => ['label' => 'Highlight – explanation', 'type' => 'textarea'],
            ] + $pairs('feature', 3, 'Feature') + [
                'science_image' => ['label' => 'Picture', 'type' => 'image'],
                'image_caption' => ['label' => 'Picture caption', 'type' => 'text'],
                'image_subcaption' => ['label' => 'Picture sub-caption', 'type' => 'text'],
                'process_title' => ['label' => 'Process heading', 'type' => 'text'],
            ] + $pairs('step', 5, 'Process step')],
            'live' => ['label' => 'In use (installed pictures & timeline)', 'fields' => [
                'ug_section_badge' => ['label' => 'Small heading', 'type' => 'text'],
                'ug_section_title' => ['label' => 'Heading', 'type' => 'text'],
                'ug_section_subtitle' => ['label' => 'Intro', 'type' => 'textarea'],
                'ug_image' => ['label' => 'Picture', 'type' => 'image'],
                'ug_annotation_top' => ['label' => 'Picture label 1', 'type' => 'text'],
                'ug_annotation_right' => ['label' => 'Picture label 2', 'type' => 'text'],
                'ug_annotation_left' => ['label' => 'Picture label 3', 'type' => 'text'],
                'ug_annotation_bottom' => ['label' => 'Picture label 4', 'type' => 'text'],
                'ug_panel_title' => ['label' => 'Timeline heading', 'type' => 'text'],
                'ug_step2_badge' => ['label' => 'Timeline step 2 – tag', 'type' => 'text'],
            ] + $pairs('ug_step', 5, 'Timeline step') + $stats('ug_stat', 4)],
            'breakdown' => ['label' => 'Stage-by-stage breakdown', 'fields' => [
                'dpb_section_title' => ['label' => 'Heading', 'type' => 'text'],
                'dpb_section_subtitle' => ['label' => 'Intro', 'type' => 'textarea'],
            ] + $pairs('dpb_card', 6, 'Stage', true) + [
                'kib_title' => ['label' => 'Highlight box – heading', 'type' => 'text'],
                'kib_desc' => ['label' => 'Highlight box – text', 'type' => 'textarea'],
                'kib_btn_text' => ['label' => 'Highlight box – button text', 'type' => 'text'],
            ]],
            'benefits' => ['label' => 'Key benefits', 'fields' => [
                'kb_section_badge' => ['label' => 'Small heading', 'type' => 'text'],
                'kb_section_title' => ['label' => 'Heading', 'type' => 'text'],
            ] + $pairs('kb_card', 6, 'Benefit')],
            'usage' => ['label' => 'Installation & coverage', 'fields' => [
                'ud_section_badge' => ['label' => 'Small heading', 'type' => 'text'],
                'ud_section_title' => ['label' => 'Heading', 'type' => 'text'],
                'ud_dosage_badge' => ['label' => 'Coverage card – label (e.g. Coverage per box)', 'type' => 'text'],
                'ud_dosage_value' => ['label' => 'Value (e.g. 1.44)', 'type' => 'text'],
                'ud_dosage_unit' => ['label' => 'Unit (e.g. sq m)', 'type' => 'text'],
                'ud_dosage_sublabel' => ['label' => 'Detail (e.g. 2 tiles of 600 × 1200 mm)', 'type' => 'text'],
                'ud_protip_text' => ['label' => 'Pro tip', 'type' => 'textarea'],
            ] + $pairs('ud_step', 4, 'Step') + [
                'ud_ideal_for' => ['label' => 'Ideal for (comma separated)', 'type' => 'text'],
            ]],
            'downloads' => ['label' => 'Downloads', 'hint' => 'Leave the link empty to show a "Request" button that opens an enquiry.', 'fields' => [
                'dl_section_badge' => ['label' => 'Small heading', 'type' => 'text'],
                'dl_section_title' => ['label' => 'Heading', 'type' => 'text'],
                'dl_section_subtitle' => ['label' => 'Intro', 'type' => 'textarea'],
            ] + (function () {
                $f = [];
                for ($i = 1; $i <= 3; $i++) {
                    $f["dl_card{$i}_title"] = ['label' => "Document {$i} – name (e.g. Catalogue)", 'type' => 'text'];
                    $f["dl_card{$i}_desc"] = ['label' => "Document {$i} – description", 'type' => 'textarea'];
                    $f["dl_card{$i}_btn_text"] = ['label' => "Document {$i} – button text", 'type' => 'text'];
                    $f["dl_card{$i}_url"] = ['label' => "Document {$i} – link", 'type' => 'url'];
                }

                return $f;
            })()],
        ];
    }

    /** @return array<string, array{label: string, type: string}> */
    public static function fields(): array
    {
        return collect(self::schema())->flatMap(fn ($g) => $g['fields'])->all();
    }

    /** Keeps only known, non-empty values as plain text (links must be http/https). */
    public static function clean(array $input): array
    {
        $out = [];
        foreach (self::fields() as $key => $field) {
            $value = $input[$key] ?? null;
            if (! is_string($value) && ! is_numeric($value)) {
                continue;
            }
            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }
            if ($field['type'] === 'url' && ! preg_match('#^https?://#i', $value)) {
                continue;
            }
            $out[$key] = mb_substr(trim(strip_tags($value)), 0, $field['type'] === 'textarea' ? 2000 : 300);
        }

        return $out;
    }

    public function __construct(private array $data, private Product $product)
    {
    }

    public static function for(Product $product): self
    {
        return new self(is_array($product->sections) ? $product->sections : [], $product);
    }

    public function has(): bool
    {
        return (bool) array_filter(array_diff_key($this->data, array_flip(['hero_badge', 'hero_subtitle', 'hero_description'])));
    }

    public function get(string $key): ?string
    {
        $v = $this->data[$key] ?? null;

        return $v === null || $v === '' ? null : (string) $v;
    }

    /** Local picture path or null (pictures still waiting to be downloaded are skipped). */
    public function image(string $key): ?string
    {
        $v = $this->get($key);

        return $v && ! str_starts_with($v, 'remote:') ? Product::assetUrl($v) : null;
    }

    /** @return array<int, array{title: ?string, desc: ?string, label?: ?string, badge?: ?string}> */
    public function items(string $prefix, int $n): array
    {
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $title = $this->get("{$prefix}{$i}_title");
            $desc = $this->get("{$prefix}{$i}_desc");
            if ($title || $desc) {
                $out[] = ['n' => $i, 'title' => $title, 'desc' => $desc, 'label' => $this->get("{$prefix}{$i}_label"), 'badge' => $this->get("{$prefix}{$i}_badge")];
            }
        }

        return $out;
    }

    /** @return array<int, array{value: string, label: ?string}> */
    public function stats(string $prefix, int $n): array
    {
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            if ($v = $this->get("{$prefix}{$i}_value")) {
                $out[] = ['value' => $v, 'label' => $this->get("{$prefix}{$i}_label")];
            }
        }

        return $out;
    }

    /** @return array<int, array{title: string, desc: ?string, btn: string, url: ?string}> */
    public function downloads(): array
    {
        $out = [];
        for ($i = 1; $i <= 3; $i++) {
            if ($t = $this->get("dl_card{$i}_title")) {
                $out[] = ['title' => $t, 'desc' => $this->get("dl_card{$i}_desc"), 'btn' => $this->get("dl_card{$i}_btn_text") ?: 'Request '.$t, 'url' => $this->get("dl_card{$i}_url")];
            }
        }

        return $out;
    }

    /** @return array<int, string> */
    public function idealFor(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->get('ud_ideal_for')))));
    }
}
