<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\SeasonBoostController;
use App\Mcp\Files;
use App\Mcp\Present;
use App\Mcp\Schema;
use App\Mcp\Tool;
use App\Mcp\ToolError;
use App\Mcp\ToolGroup;
use App\Models\Banner;
use App\Models\Campaign;
use App\Models\City;
use App\Models\CityTemplate;
use App\Models\Event;
use App\Models\Lead;
use App\Models\MissingPath;
use App\Models\Redirect;
use App\Models\SeasonBoost;
use App\Models\User;

/** Marketing: city pages and their templates, campaigns, home banners, season boosts and redirects. */
class MarketingTools extends ToolGroup
{
    private const ADMIN = [User::ROLE_ADMIN];

    public static function tools(): array
    {
        return [...self::cities(), ...self::campaigns(), ...self::banners(), ...self::seasons(), ...self::redirects()];
    }

    /** @return list<Tool> */
    private static function cities(): array
    {
        $fields = [
            'name' => Schema::string('City name', 100),
            'slug' => Schema::string('Address part (default from the name); changing it redirects the old pages', 120),
            'state' => Schema::string('State', 100),
            'nearby' => Schema::list(['type' => 'string'], 'Slugs of nearby cities linked from this city (max 12)', 12),
            'areas' => Schema::string('Areas / localities served, comma-separated', 500),
            'phone' => Schema::string('Local phone number', 30),
            'delivery_time' => Schema::string('Delivery time, e.g. 2–3 days', 60),
            'intro' => Schema::string('City intro paragraph', 1000),
            'faqs' => Schema::faqs(),
            'sort' => Schema::int('Order', 0, 100000),
            'is_active' => Schema::bool('City pages live'),
            'is_featured' => Schema::bool('Shown in the footer / featured lists'),
            'noindex' => Schema::bool('Keep this city\'s pages out of search engines'),
            'image' => Schema::file('City image (PNG, JPG or WebP, max 2 MB).'),
            'remove_image' => Schema::bool('Remove the image'),
        ];
        $templateFields = [
            'keyword' => Schema::string('Keyword, e.g. PGVT tiles', 80),
            'slug' => Schema::string('Address part: /{slug}-supplier-in-{city}; changing it redirects all its pages', 80),
            'is_active' => Schema::bool('Pages live for every active city'),
            'h1' => Schema::string('H1 with placeholders such as {keyword}, {city}, {state}', 190),
            'meta_title' => Schema::string('SEO title template', 190),
            'meta_description' => Schema::string('SEO description template', 300),
            'intros' => Schema::list(['type' => 'string'], 'Intro variants (one is picked per city; the list replaces the current one)', 10),
            'bodies' => Schema::list(['type' => 'string'], 'Body HTML variants (the list replaces the current one)', 10),
            'faqs' => Schema::faqs(),
        ];

        return [
            Tool::read('list_cities', 'City master list with page views and leads from city pages in the last 30 days, plus the page templates.', [
                'q' => Schema::string('Search city or state'),
            ], [], function (array $a) {
                $since = now()->subDays(30);
                $slugOf = fn (?string $path) => preg_match('/-supplier-in-([a-z0-9-]+)/', (string) $path, $m) ? $m[1] : null;
                $views = Event::where('type', 'page_view')->where('created_at', '>=', $since)->where('path', 'like', '%-supplier-in-%')
                    ->selectRaw('path, count(*) as n')->groupBy('path')->get()->groupBy(fn ($r) => $slugOf($r->path))->map->sum('n');
                $leads = Lead::where('created_at', '>=', $since)->where('status', '!=', 'spam')->where('page_url', 'like', '%-supplier-in-%')
                    ->get(['page_url'])->groupBy(fn ($l) => $slugOf($l->page_url))->map->count();
                $cities = City::query()
                    ->when($a['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('state', 'like', "%{$t}%")))
                    ->orderBy('state')->orderBy('sort')->orderBy('name')->get();

                return [
                    'cities' => $cities->map(fn (City $c) => [
                        'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'state' => $c->state, 'is_active' => $c->is_active,
                        'is_featured' => $c->is_featured, 'views_30_days' => (int) ($views[$c->slug] ?? 0), 'leads_30_days' => (int) ($leads[$c->slug] ?? 0), 'hub_url' => $c->hubUrl(),
                    ])->all(),
                    'templates' => CityTemplate::with('category:id,name')->orderBy('keyword')->get()->map(fn ($t) => self::templateRow($t))->all(),
                    'live_pages' => $cities->where('is_active', true)->count() * CityTemplate::where('is_active', true)->count(),
                ];
            }, self::ADMIN),

            Tool::read('get_city', 'One city with all fields and the addresses of its pages.', [
                'city' => Schema::ref('City id or slug'),
            ], ['city'], fn (array $a) => self::cityDetail(self::find(City::class, $a['city'], ['slug'])), self::ADMIN),

            new Tool('create_city', 'Add a city: its pages go live for every active template.', $fields, ['name'], function (array $a, User $user) {
                $before = self::maxId(City::class);
                $result = self::call($user, CityController::class, 'store', self::files(array_merge(['is_active' => true], $a), ['image']));

                return self::done($result, ['city' => ($c = self::created(City::class, $before)) ? self::cityDetail($c) : null]);
            }),

            new Tool('update_city', 'Edit a city. Only the fields you send change.', ['city' => Schema::ref('City id or slug'), ...$fields], ['city'], function (array $a, User $user) {
                $city = self::find(City::class, $a['city'], ['slug']);
                $current = $city->only(['name', 'slug', 'state', 'areas', 'phone', 'delivery_time', 'intro', 'sort', 'is_active', 'is_featured', 'noindex']) + ['nearby' => (array) $city->nearby, 'faqs' => (array) $city->faqs];
                $input = self::files(self::merge($current, $a, [...array_keys($current), 'image', 'remove_image']), ['image']);

                return self::done(self::call($user, CityController::class, 'update', $input, ['city' => $city]), ['city' => self::cityDetail($city->fresh())]);
            }),

            new Tool('delete_city', 'Delete a city: its pages then return "not found" (add redirects if they had traffic). Prefer is_active=false. Confirm with the user first.', [
                'city' => Schema::ref('City id or slug'),
            ], ['city'], fn (array $a, User $user) => self::done(self::call($user, CityController::class, 'destroy', [], ['city' => self::find(City::class, $a['city'], ['slug'])])), destructive: true),

            new Tool('import_cities', 'Add or update many cities from CSV. Header row with at least "name"; optional columns: slug, state, delivery_time, nearby (slugs separated by ;), phone, areas, featured, active (yes/no). Existing cities (same slug) are updated.', [
                'csv' => Schema::string('CSV text, or an https link / data: URI of a CSV file'),
            ], ['csv'], function (array $a, User $user) {
                $csv = trim((string) $a['csv']);
                $file = preg_match('#^(https?://|data:)#i', $csv) ? Files::upload($csv, 'cities.csv') : Files::upload('data:text/csv;base64,'.base64_encode($csv."\n"), 'cities.csv');

                return self::done(self::call($user, CityController::class, 'import', ['csv' => $file]));
            }),

            Tool::read('get_city_template', 'One city page template (one per tile collection) with its intro and body variants and FAQs.', [
                'template' => Schema::ref('Template id or slug'),
            ], ['template'], function (array $a) {
                $t = self::find(CityTemplate::class, $a['template'], ['slug'], ['category:id,name']);
                $sample = City::active()->first();

                return Present::model($t, ['category' => $t->category, 'hub_url' => $t->hubUrl(), 'sample_page_url' => $sample?->pageUrl($t)]);
            }, self::ADMIN),

            new Tool('update_city_template', 'Edit a city page template. Only the fields you send change; intros, bodies and FAQs replace their lists.', ['template' => Schema::ref('Template id or slug'), ...$templateFields], ['template'], function (array $a, User $user) {
                $t = self::find(CityTemplate::class, $a['template'], ['slug']);
                $current = $t->only(['keyword', 'slug', 'is_active', 'h1', 'meta_title', 'meta_description']) + ['intros' => (array) $t->intros, 'bodies' => (array) $t->bodies, 'faqs' => (array) $t->faqs];
                $input = self::merge($current, $a, array_keys($current));

                return self::done(self::call($user, CityController::class, 'updateTemplate', $input, ['template' => $t]), ['template' => self::templateRow($t->fresh())]);
            }),
        ];
    }

    /** @return list<Tool> */
    private static function campaigns(): array
    {
        $fields = [
            'name' => Schema::string('Campaign name', 120),
            'priority' => Schema::int('Priority; the highest matching campaign wins', 0, 1000),
            'is_active' => Schema::bool('Switched on'),
            'starts_at' => Schema::string('Start, YYYY-MM-DD HH:MM (blank = now)'),
            'ends_at' => Schema::string('End, YYYY-MM-DD HH:MM (blank = no end)'),
            'countries' => Schema::list(['type' => 'string'], 'Two-letter country codes (blank = everywhere)', 50),
            'states' => Schema::list(['type' => 'string'], 'Indian states (blank = all)', 40),
            'cities' => Schema::list(['type' => 'string'], 'City names (blank = all)', 100),
            'audience' => Schema::list(Schema::enum(array_keys(Campaign::AUDIENCES), 'Audience'), 'Who sees it (blank = everyone)'),
            'days' => Schema::list(['type' => 'integer', 'minimum' => 0, 'maximum' => 6], 'Weekdays 0 = Sun … 6 = Sat (blank = every day)'),
            'time_from' => Schema::string('Daily from HH:MM (India time)'),
            'time_to' => Schema::string('Daily until HH:MM'),
            'offer_text' => Schema::string('Offer line', 160),
            'lead_banner_text' => Schema::string('Text in the top lead banner while it runs', 160),
            'recommended_product_ids' => Schema::ids('Up to 4 products recommended while it runs', 4),
        ];
        $keys = array_keys($fields);

        return [
            Tool::read('list_campaigns', 'Campaigns (who sees which banners, offer and products, where and when), with banner counts, clicks, views and leads.', [], [], function () {
                $clicks = Event::where('type', 'banner_click')->where('value', 'like', 'campaign:%')->selectRaw('value, count(*) as n')->groupBy('value')->pluck('n', 'value');

                return ['items' => Campaign::withCount('banners')->orderByDesc('is_active')->orderByDesc('priority')->orderBy('name')->get()
                    ->map(fn ($c) => Present::model($c, ['status' => $c->statusLabel(), 'banners' => $c->banners_count, 'banner_clicks' => (int) ($clicks['campaign:'.$c->id] ?? 0)]))->all()];
            }, self::ADMIN),

            Tool::read('get_campaign', 'One campaign with its targeting and banners.', [
                'campaign' => Schema::int('Campaign id'),
            ], ['campaign'], function (array $a) {
                $c = self::find(Campaign::class, $a['campaign'], [], ['banners']);

                return Present::model($c, ['status' => $c->statusLabel(), 'banners' => $c->banners->map(fn ($b) => self::bannerRow($b))->all()]);
            }, self::ADMIN),

            new Tool('create_campaign', 'Create a campaign; then add its banners with create_banner (campaign_id).', $fields, ['name'], function (array $a, User $user) {
                $before = self::maxId(Campaign::class);
                $result = self::call($user, CampaignController::class, 'store', self::campaignInput(array_merge(['priority' => 10, 'is_active' => true], $a)));

                return self::done($result, ['campaign' => Present::model(self::created(Campaign::class, $before))]);
            }),

            new Tool('update_campaign', 'Edit a campaign. Only the fields you send change; lists replace the current ones.', ['campaign' => Schema::int('Campaign id'), ...$fields], ['campaign'], function (array $a, User $user) use ($keys) {
                $c = self::find(Campaign::class, $a['campaign']);
                $current = collect($c->only($keys))->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : $v)->all();
                $result = self::call($user, CampaignController::class, 'update', self::campaignInput(self::merge($current, $a, $keys)), ['campaign' => $c]);

                return self::done($result, ['campaign' => Present::model($c->fresh())]);
            }),

            new Tool('duplicate_campaign', 'Copy a campaign with its banners (the copy is switched off).', [
                'campaign' => Schema::int('Campaign id'),
            ], ['campaign'], function (array $a, User $user) {
                $before = self::maxId(Campaign::class);
                $result = self::call($user, CampaignController::class, 'duplicate', [], ['campaign' => self::find(Campaign::class, $a['campaign'], [], ['banners'])]);

                return self::done($result, ['campaign' => Present::model(self::created(Campaign::class, $before))]);
            }),

            new Tool('delete_campaign', 'Delete a campaign and its banners. Prefer is_active=false. Confirm with the user first.', [
                'campaign' => Schema::int('Campaign id'),
            ], ['campaign'], fn (array $a, User $user) => self::done(self::call($user, CampaignController::class, 'destroy', [], ['campaign' => self::find(Campaign::class, $a['campaign'])])), destructive: true),
        ];
    }

    /** @return list<Tool> */
    private static function banners(): array
    {
        $url = 'Link: a path such as /products or a full https:// address';
        $fields = [
            'campaign_id' => Schema::int('Campaign id; leave out (or 0) for a default banner shown when no campaign matches'),
            'eyebrow' => Schema::string('Small label above the headline', 80),
            'headline' => Schema::string('Headline', 160),
            'text' => Schema::string('Text', 400),
            'offer' => Schema::string('Offer badge', 120),
            'cta_label' => Schema::string('Main button label', 40),
            'cta_url' => Schema::string($url, 500),
            'cta2_label' => Schema::string('Second button label', 40),
            'cta2_url' => Schema::string($url, 500),
            'image_desktop' => Schema::file('Desktop image, at least 800 px wide (max 4 MB).'),
            'image_mobile' => Schema::file('Mobile image, at least 400 px wide (max 2 MB).'),
            'remove_image_desktop' => Schema::bool('Remove the desktop image'),
            'remove_image_mobile' => Schema::bool('Remove the mobile image'),
            'image_alt' => Schema::string('Image alt text', 190),
            'video_url' => Schema::string('YouTube or Vimeo link, or a direct .mp4', 500),
            'product_ids' => Schema::ids('Up to 2 products shown on the banner', 2),
            'theme' => Schema::enum(['dark', 'light'], 'Text colour scheme'),
            'sort' => Schema::int('Order', 0, 100000),
            'is_active' => Schema::bool('Shown'),
        ];
        $keys = ['campaign_id', 'eyebrow', 'headline', 'text', 'offer', 'cta_label', 'cta_url', 'cta2_label', 'cta2_url', 'image_alt', 'video_url', 'product_ids', 'theme', 'sort', 'is_active'];

        return [
            Tool::read('list_banners', 'Home page hero banners: the default ones (no campaign), or a campaign\'s.', [
                'campaign' => Schema::int('Campaign id (default: the default banners)'),
            ], [], fn (array $a) => [
                'items' => Banner::where('campaign_id', $a['campaign'] ?? null)->orderBy('sort')->orderBy('id')->get()->map(fn ($b) => self::bannerRow($b))->all(),
            ], self::ADMIN),

            new Tool('create_banner', 'Add a home page banner (default, or for a campaign).', $fields, ['headline'], function (array $a, User $user) {
                $input = self::files(array_merge(['is_active' => true, 'theme' => 'dark', 'sort' => 10], $a), ['image_desktop', 'image_mobile']);
                $input['campaign_id'] = ($input['campaign_id'] ?? null) ?: null;
                $before = self::maxId(Banner::class);
                $result = self::call($user, BannerController::class, 'store', $input);

                return self::done($result, ['banner' => ($b = self::created(Banner::class, $before)) ? self::bannerRow($b) : null]);
            }),

            new Tool('update_banner', 'Edit a banner. Only the fields you send change.', ['banner' => Schema::int('Banner id'), ...$fields], ['banner'], function (array $a, User $user) use ($keys) {
                $b = self::find(Banner::class, $a['banner']);
                $input = self::files(self::merge($b->only($keys), $a, [...$keys, 'image_desktop', 'image_mobile', 'remove_image_desktop', 'remove_image_mobile']), ['image_desktop', 'image_mobile']);
                $input['campaign_id'] = ($input['campaign_id'] ?? null) ?: null;

                return self::done(self::call($user, BannerController::class, 'update', $input, ['banner' => $b]), ['banner' => self::bannerRow($b->fresh())]);
            }),

            new Tool('duplicate_banner', 'Copy a banner (the copy is hidden).', [
                'banner' => Schema::int('Banner id'),
            ], ['banner'], function (array $a, User $user) {
                $before = self::maxId(Banner::class);
                $result = self::call($user, BannerController::class, 'duplicate', [], ['banner' => self::find(Banner::class, $a['banner'])]);

                return self::done($result, ['banner' => ($b = self::created(Banner::class, $before)) ? self::bannerRow($b) : null]);
            }),

            new Tool('delete_banner', 'Delete a banner. Prefer is_active=false. Confirm with the user first.', [
                'banner' => Schema::int('Banner id'),
            ], ['banner'], fn (array $a, User $user) => self::done(self::call($user, BannerController::class, 'destroy', [], ['banner' => self::find(Banner::class, $a['banner'])])), destructive: true),
        ];
    }

    /** @return list<Tool> */
    private static function seasons(): array
    {
        $fields = [
            'name' => Schema::string('Season / festival name', 120),
            'starts_md' => Schema::string('Start MM-DD, e.g. 10-01'),
            'ends_md' => Schema::string('End MM-DD (may cross the new year)'),
            'regions' => Schema::list(['type' => 'string'], 'Indian states (blank = all)', 40),
            'category_ids' => Schema::ids('Collections lifted'),
            'product_ids' => Schema::ids('Products lifted', 40),
            'boost' => Schema::number('Boost (1–200)'),
            'is_active' => Schema::bool('On'),
        ];
        $keys = array_keys($fields);

        return [
            Tool::read('list_season_boosts', 'Season / festival calendar that lifts chosen collections and products in recommendations.', [], [], fn () => [
                'items' => SeasonBoost::orderBy('starts_md')->get()->map(fn ($s) => Present::model($s, ['running_now' => $s->isOn()]))->all(),
            ], self::ADMIN),

            new Tool('create_season_boost', 'Add a season boost (used from the next daily refresh).', $fields, ['name', 'starts_md', 'ends_md'], function (array $a, User $user) {
                $before = self::maxId(SeasonBoost::class);
                $result = self::call($user, SeasonBoostController::class, 'store', array_merge(['boost' => 20, 'is_active' => true], $a));

                return self::done($result, ['season' => Present::model(self::created(SeasonBoost::class, $before))]);
            }),

            new Tool('update_season_boost', 'Edit a season boost. Only the fields you send change.', ['season' => Schema::int('Season boost id'), ...$fields], ['season'], function (array $a, User $user) use ($keys) {
                $s = self::find(SeasonBoost::class, $a['season']);

                return self::done(self::call($user, SeasonBoostController::class, 'update', self::merge($s->only($keys), $a, $keys), ['seasonBoost' => $s]), ['season' => Present::model($s->fresh())]);
            }),

            new Tool('delete_season_boost', 'Delete a season boost. Confirm with the user first.', [
                'season' => Schema::int('Season boost id'),
            ], ['season'], fn (array $a, User $user) => self::done(self::call($user, SeasonBoostController::class, 'destroy', [], ['seasonBoost' => self::find(SeasonBoost::class, $a['season'])])), destructive: true),
        ];
    }

    /** @return list<Tool> */
    private static function redirects(): array
    {
        return [
            Tool::read('list_redirects', '301 redirects (most used first, 50 per page) and addresses visitors hit recently that were not found (candidates for a redirect).', [
                'q' => Schema::string('Search old or new address'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $page = Redirect::query()
                    ->when($a['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('from_path', 'like', "%{$t}%")->orWhere('to_url', 'like', "%{$t}%")))
                    ->orderByDesc('hits')->orderBy('from_path')->paginate(50, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn ($r) => Present::model($r)) + [
                    'not_found_recently' => MissingPath::whereNotIn('path', Redirect::select('from_path'))->where('last_hit_at', '>=', now()->subDays(60))
                        ->orderByDesc('hits')->limit(25)->get(['path', 'referrer', 'hits', 'last_hit_at']),
                ];
            }, self::ADMIN),

            new Tool('save_redirects', 'Add 301 redirects (an old address again replaces its target).', [
                'redirects' => Schema::list(Schema::object(['from' => Schema::string('Old path, e.g. /old-page'), 'to' => Schema::string('New path or full https:// address')], '', ['from', 'to']), 'Redirects to add', 2000),
            ], ['redirects'], function (array $a, User $user) {
                $lines = collect($a['redirects'])->map(fn ($r) => trim((string) ($r['from'] ?? '')).' '.trim((string) ($r['to'] ?? '')))->implode("\n");
                if (trim($lines) === '') {
                    throw new ToolError('Give at least one redirect.');
                }

                return self::done(self::call($user, RedirectController::class, 'store', ['lines' => $lines]));
            }),

            new Tool('delete_redirect', 'Remove a redirect. Confirm with the user first.', [
                'redirect' => Schema::ref('Redirect id or old path'),
            ], ['redirect'], fn (array $a, User $user) => self::done(self::call($user, RedirectController::class, 'destroy', [], ['redirect' => self::find(Redirect::class, $a['redirect'], ['from_path'])])), destructive: true),
        ];
    }

    private static function campaignInput(array $a): array
    {
        $input = collect($a)->except(['campaign', 'countries', 'cities'])->all();
        $input['countries_text'] = implode(', ', (array) ($a['countries'] ?? []));
        $input['cities_text'] = implode(', ', (array) ($a['cities'] ?? []));
        $input['days'] = array_map('strval', (array) ($a['days'] ?? []));
        foreach (['time_from', 'time_to'] as $t) {
            $input[$t] = ! empty($input[$t]) ? substr((string) $input[$t], 0, 5) : null;
        }

        return $input;
    }

    private static function cityDetail(City $city): array
    {
        return Present::model($city, [
            'hub_url' => $city->hubUrl(),
            'image_url' => $city->imageUrl(),
            'page_urls' => CityTemplate::where('is_active', true)->get()->map(fn ($t) => $city->pageUrl($t))->all(),
        ]);
    }

    private static function templateRow(CityTemplate $t): array
    {
        return ['id' => $t->id, 'keyword' => $t->keyword, 'slug' => $t->slug, 'is_active' => $t->is_active, 'collection' => $t->category?->name, 'hub_url' => $t->hubUrl()];
    }

    private static function bannerRow(Banner $b): array
    {
        return Present::model($b, ['image_desktop_url' => Present::asset($b->image_desktop), 'image_mobile_url' => Present::asset($b->image_mobile)]);
    }
}
