<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Admin\AnalyticsController;
use App\Mcp\Present;
use App\Mcp\Schema;
use App\Mcp\Server;
use App\Mcp\Tool;
use App\Mcp\ToolGroup;
use App\Models\Category;
use App\Models\Event;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LinkOpen;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use App\Models\Visitor;
use App\Support\Analytics;
use App\Support\Settings;

/** Who am I, the dashboard and the analytics report. */
class OverviewTools extends ToolGroup
{
    public static function tools(): array
    {
        return [
            Tool::read('whoami', 'The team member this connector acts as, their role, the site and admin addresses, and how many tools that role can use. Call this first.', [], [], function (array $a, User $user) {
                return [
                    'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'role_label' => $user->roleLabel()],
                    'site' => ['name' => app(Settings::class)->get('site_name'), 'url' => url('/'), 'admin_url' => url(config('unicrop.admin_path'))],
                    'tools_available' => count(array_filter(Server::allTools(), fn (Tool $t) => $t->allows($user))),
                    'roles' => ['admin' => 'everything', 'sales' => 'leads, customers, follow-ups, quotations, tickets and links', 'viewer' => 'read only'],
                ];
            }),

            Tool::read('get_dashboard', 'Admin dashboard: lead and catalogue counts, visitors online and today, top viewed products this week, recent leads, recent tracked-link opens, my follow-ups due today and the launch checklist.', [], [], function (array $a, User $user) {
                $settings = app(Settings::class);

                return Present::plain([
                    'stats' => [
                        'new_leads' => Lead::where('status', 'new')->count(),
                        'leads_last_7_days' => Lead::where('status', '!=', 'spam')->where('created_at', '>=', now()->subDays(7))->count(),
                        'active_products' => Product::where('is_active', true)->count(),
                        'active_products_without_photo' => Product::where('is_active', true)->whereNull('image')->count(),
                        'categories' => Category::count(),
                        'pages' => Page::count(),
                        'users' => User::count(),
                    ],
                    'traffic' => [
                        'online_now' => Visitor::where('last_seen_at', '>=', now()->subMinutes(5))->count(),
                        'visitors_today' => Visit::where('started_at', '>=', today())->distinct('visitor_id')->count('visitor_id'),
                        'top_products_7_days' => Event::where('type', 'product_view')->where('created_at', '>=', now()->subDays(7))
                            ->selectRaw('product_id, count(*) as views')->groupBy('product_id')->orderByDesc('views')->limit(5)
                            ->with('product:id,name,slug')->get()->map(fn ($r) => ['product' => $r->product, 'views' => (int) $r->views]),
                    ],
                    'recent_leads' => Lead::where('status', '!=', 'spam')->with('items:id,lead_id,product_name')->latest()->limit(6)->get()
                        ->map(fn (Lead $l) => SalesTools::leadRow($l)),
                    'recent_link_opens' => LinkOpen::with('link.customer:id,name')->where('expired', false)->latest('opened_at')->limit(5)->get()
                        ->map(fn ($o) => ['link_id' => $o->tracked_link_id, 'label' => $o->link?->label, 'customer' => $o->link?->customer, 'opened_at' => $o->opened_at, 'device' => $o->device]),
                    'my_follow_ups_due' => FollowUp::open()->where('user_id', $user->id)->where('due_at', '<=', now()->endOfDay())
                        ->with(['lead:id,reference,name', 'customer:id,name'])->orderBy('due_at')->limit(8)->get()
                        ->map(fn ($f) => SalesTools::followUpRow($f)),
                    'setup_checklist' => [
                        'logo_uploaded' => (bool) $settings->get('logo'),
                        'phone_number' => (bool) $settings->get('phone_primary'),
                        'whatsapp_number' => (bool) $settings->get('whatsapp_number'),
                        'sales_email' => (bool) $settings->get('email_sales'),
                        'address' => (bool) $settings->get('address'),
                        'google_maps_location' => (bool) $settings->get('map_embed_url'),
                    ],
                ]);
            }),

            Tool::read('get_analytics', 'Analytics report (Admin → Analytics): KPIs with change against the previous period, daily visitors and enquiries, funnel, traffic sources, campaigns, top products and collections, searches, locations, lead types, forms, audience, tracked links, and hot / silent customers to call.', [
                'range' => Schema::enum([...array_keys(AnalyticsController::RANGES), 'custom'], 'Period (default 30 = last 30 days). "custom" needs from and to.'),
                'from' => Schema::string('Start date YYYY-MM-DD (range custom)'),
                'to' => Schema::string('End date YYYY-MM-DD (range custom)'),
                'sections' => Schema::list(Schema::enum(['kpis', 'daily', 'funnel', 'sources', 'campaigns', 'products', 'categories', 'searches', 'locations', 'products_by_state', 'lead_types', 'forms', 'audience', 'links', 'hot_customers', 'silent_customers'], 'Section'), 'Only these sections (default: all)'),
            ], [], function (array $a) {
                $range = (string) ($a['range'] ?? '30');
                $range = $range === 'custom' || isset(AnalyticsController::RANGES[$range]) ? $range : '30';
                $an = Analytics::forRange($range, $a['from'] ?? null, $a['to'] ?? null);
                $want = fn (string $s) => empty($a['sections']) || in_array($s, $a['sections'], true);

                $out = ['from' => $an->from->toDateString(), 'to' => $an->to->toDateString()];
                if ($want('kpis')) {
                    $kpis = $an->kpis();
                    $prev = $an->previous()->kpis();
                    $out['kpis'] = $kpis;
                    $out['change_percent_vs_previous_period'] = collect($kpis)->map(fn ($v, $k) => Analytics::delta($v, $prev[$k] ?? 0))->all();
                }
                $sections = [
                    'daily' => fn () => $an->daily(),
                    'funnel' => fn () => $an->funnel(),
                    'sources' => fn () => $an->sources(),
                    'campaigns' => fn () => $an->campaigns(),
                    'products' => fn () => $an->products(),
                    'categories' => fn () => $an->categories(),
                    'searches' => fn () => $an->searches(),
                    'locations' => fn () => $an->locations(),
                    'products_by_state' => fn () => $an->productsByState(),
                    'lead_types' => fn () => $an->leadTypes(),
                    'forms' => fn () => $an->forms(),
                    'audience' => fn () => $an->audience(),
                    'links' => fn () => $an->links(),
                    'hot_customers' => fn () => Analytics::hotCustomers(),
                    'silent_customers' => fn () => Analytics::silentCustomers(),
                ];
                foreach ($sections as $key => $make) {
                    if ($want($key)) {
                        $out[$key] = Present::plain($make());
                    }
                }

                return $out;
            }),
        ];
    }
}
