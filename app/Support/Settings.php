<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Site settings: database values on top of the defaults in config/unicrop.php.
 * Loaded once per request and cached until an admin saves.
 */
class Settings
{
    private const CACHE_KEY = 'site-settings';

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->values ??= array_merge(self::defaults(), $this->stored());
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function put(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    /**
     * @return array<string, array{label: string, type: string, default: mixed, rules: mixed}>
     */
    public static function fields(): array
    {
        return collect(config('unicrop.settings'))->flatMap(fn ($group) => $group['fields'])->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return collect(self::fields())->map(fn ($field) => $field['default'])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function stored(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
        } catch (Throwable) {
            // Database not ready yet (fresh install) — fall back to defaults.
            return [];
        }
    }

    /**
     * Digits-only WhatsApp link with a pre-written message (requirements 15). Without a message the
     * global one is used: "Hi, I want more information about {company_name}."
     */
    public function whatsappUrl(?string $message = null): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $this->get('whatsapp_number'));

        if ($number === '') {
            return null;
        }

        $text = $message ?? $this->whatsappMessage('whatsapp_message');

        return 'https://wa.me/'.$number.($text ? '?text='.rawurlencode($text) : '');
    }

    /**
     * Fills a WhatsApp template from settings. Variables: {company_name}, {product_name}, {product_url},
     * {page_title}, {city}, {state}, {category}, {size} (older templates: {product}, {url}, {pack}, {qty}).
     *
     * @param  array<string, string|null>  $vars
     */
    public function whatsappMessage(string $key, array $vars = [], ?string $template = null): string
    {
        $template ??= (string) $this->get($key, config("unicrop.settings.contact.fields.{$key}.default", ''));
        $map = ['{company_name}' => (string) $this->get('site_name')];
        foreach ($vars as $name => $value) {
            $map['{'.$name.'}'] = (string) $value;
        }

        return trim(preg_replace('/\s{2,}/', ' ', strtr($template, $map)));
    }

    /** Page, blog or city message with its own variables. */
    public function pageWhatsappUrl(string $key, array $vars = [], ?string $template = null): ?string
    {
        return $this->whatsappUrl($this->whatsappMessage($key, $vars, filled($template) ? $template : null));
    }

    /**
     * WhatsApp message for a product page. {size} (and the older {pack}/{qty}) stay in the returned
     * template so the page script can fill them in as the buyer picks a size.
     */
    public function productWhatsappTemplate(\App\Models\Product $product): string
    {
        return strtr((string) $this->get('whatsapp_product_message'), [
            '{product_name}' => $product->name,
            '{product}' => $product->name,
            '{product_url}' => $product->url(),
            '{url}' => $product->url(),
            '{company_name}' => (string) $this->get('site_name'),
        ]);
    }

    public function productWhatsappUrl(\App\Models\Product $product, ?string $size = null, ?string $qty = null): ?string
    {
        $message = strtr($this->productWhatsappTemplate($product), [
            '{size}' => $size ? " ({$size})" : '',
            '{pack}' => $size ? " ({$size})" : '',
            '{qty}' => $qty ? ", qty {$qty}" : '',
        ]);

        return $this->whatsappUrl(trim($message));
    }

    public function telUrl(?string $phone = null): ?string
    {
        $phone ??= $this->get('phone_primary');
        $digits = preg_replace('/[^\d+]+/', '', (string) $phone);

        return $digits === '' ? null : 'tel:'.$digits;
    }

    public function assetUrl(string $key): ?string
    {
        $path = $this->get($key);

        return $path ? asset($path) : null;
    }

    /**
     * @return array<string, string> network => url
     */
    public function socialLinks(): array
    {
        return collect(['facebook', 'instagram', 'linkedin', 'youtube', 'x'])
            ->mapWithKeys(fn ($network) => [$network => $this->get('social_'.$network)])
            ->filter()
            ->all();
    }
}
