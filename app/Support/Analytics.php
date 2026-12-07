<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Lead;
use App\Models\LeadItem;
use App\Models\LinkOpen;
use App\Models\TrackedLink;
use App\Models\Visit;
use App\Models\Visitor;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * All numbers for the analytics dashboard for one date range. Every
 * section reads the same [from, to] slice, so the numbers agree.
 */
class Analytics
{
    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    public function __construct(CarbonImmutable $from, CarbonImmutable $to)
    {
        $this->from = $from->startOfDay();
        $this->to = $to->endOfDay();
    }

    public static function forRange(string $range, ?string $from = null, ?string $to = null): self
    {
        $today = CarbonImmutable::today();

        if ($range === 'custom' && $from && $to) {
            try {
                $f = CarbonImmutable::parse($from);
                $t = CarbonImmutable::parse($to);

                return $f->lte($t) ? new self($f, min($t, $today)) : new self($t, $f);
            } catch (\Throwable) {
                // fall through to the default range
            }
        }

        $days = ['today' => 1, '7' => 7, '30' => 30, '90' => 90, '365' => 365][$range] ?? 30;

        return new self($today->subDays($days - 1), $today);
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to->startOfDay()) + 1;
    }

    /** The same-length period just before this one, for deltas. */
    public function previous(): self
    {
        $days = $this->days();

        return new self($this->from->subDays($days), $this->from->subDay());
    }

    private function between(string $column): array
    {
        return [$column, [$this->from, $this->to]];
    }

    /**
     * @return array<string, int|float>
     */
    public function kpis(): array
    {
        $visitors = Visit::whereBetween(...$this->between('started_at'))->distinct()->count('visitor_id');
        $leads = Lead::where('status', '!=', 'spam')->whereBetween(...$this->between('created_at'))->count();
        $convertedVisitors = Event::where('type', 'lead')->whereBetween(...$this->between('created_at'))->distinct()->count('visitor_id');

        return [
            'visitors' => $visitors,
            'visits' => Visit::whereBetween(...$this->between('started_at'))->count(),
            'pageviews' => (int) Visit::whereBetween(...$this->between('started_at'))->sum('pageviews'),
            'leads' => $leads,
            'conversion' => $visitors ? round($convertedVisitors / $visitors * 100, 1) : 0.0,
            'cart_adds' => Event::whereIn('type', ['add_to_cart', 'inquiry_open'])->whereBetween(...$this->between('created_at'))->count(),
            'whatsapp' => Event::where('type', 'whatsapp_click')->whereBetween(...$this->between('created_at'))->count(),
            'new_customers' => Customer::whereBetween(...$this->between('created_at'))->count(),
            'link_opens' => LinkOpen::where('expired', false)->whereBetween(...$this->between('opened_at'))->count(),
        ];
    }

    /**
     * Visitors and leads per day (every day present, zero-filled).
     *
     * @return list<array{date: string, label: string, visitors: int, leads: int}>
     */
    public function daily(): array
    {
        $visitors = Visit::whereBetween(...$this->between('started_at'))
            ->selectRaw('DATE(started_at) as d, count(distinct visitor_id) as n')
            ->groupBy('d')->pluck('n', 'd');
        $leads = Lead::where('status', '!=', 'spam')->whereBetween(...$this->between('created_at'))
            ->selectRaw('DATE(created_at) as d, count(*) as n')
            ->groupBy('d')->pluck('n', 'd');

        $rows = [];
        foreach (CarbonPeriod::create($this->from, $this->to->startOfDay()) as $day) {
            $key = $day->toDateString();
            $rows[] = [
                'date' => $key,
                'label' => $day->format('d M'),
                'visitors' => (int) ($visitors[$key] ?? 0),
                'leads' => (int) ($leads[$key] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Distinct visitors reaching each step within the period.
     *
     * @return list<array{label: string, count: int, rate: float, step: float}>
     */
    public function funnel(): array
    {
        $visited = Visit::whereBetween(...$this->between('started_at'))->distinct()->count('visitor_id');
        $count = fn (array $types) => Event::whereIn('type', $types)->whereBetween(...$this->between('created_at'))->distinct()->count('visitor_id');

        $steps = [
            ['label' => 'Visited the website', 'count' => $visited],
            ['label' => 'Viewed a product', 'count' => $count(['product_view'])],
            ['label' => 'Showed buying interest (inquiry, WhatsApp, call)', 'count' => $count(['add_to_cart', 'inquiry_open', 'callback_open', 'business_open', 'price_click', 'whatsapp_click', 'call_click', 'quote_click'])],
            ['label' => 'Sent an enquiry', 'count' => $count(['lead'])],
        ];

        $previous = null;
        foreach ($steps as &$step) {
            $step['rate'] = $visited ? round($step['count'] / $visited * 100, 1) : 0.0;
            $step['step'] = $previous ? round($step['count'] / $previous * 100, 1) : 100.0;
            $previous = $step['count'] ?: null;
        }

        return $steps;
    }

    /**
     * Visits, visitors and enquiries per traffic source.
     */
    public function sources(): Collection
    {
        $visits = Visit::whereBetween(...$this->between('started_at'))
            ->selectRaw("COALESCE(source, 'direct') as src, count(*) as visits, count(distinct visitor_id) as visitors")
            ->groupBy('src')->get()->keyBy('src');

        // An enquiry is credited to the source of the visit it happened in.
        $leads = Event::where('events.type', 'lead')->whereBetween(...$this->between('events.created_at'))
            ->join('visits', 'visits.id', '=', 'events.visit_id')
            ->selectRaw("COALESCE(visits.source, 'direct') as src, count(*) as leads")
            ->groupBy('src')->pluck('leads', 'src');

        return $visits->map(fn ($row) => [
            'source' => $row->src,
            'visits' => (int) $row->visits,
            'visitors' => (int) $row->visitors,
            'leads' => (int) ($leads[$row->src] ?? 0),
            'conversion' => $row->visitors ? round(($leads[$row->src] ?? 0) / $row->visitors * 100, 1) : 0.0,
        ])->sortByDesc('visitors')->values();
    }

    public function campaigns(): Collection
    {
        return Visit::whereBetween(...$this->between('started_at'))
            ->whereNotNull('utm_campaign')->where(fn ($q) => $q->whereNull('utm_medium')->orWhere('utm_medium', '!=', 'tracked_link'))
            ->selectRaw('utm_campaign, utm_source, utm_medium, count(*) as visits, count(distinct visitor_id) as visitors')
            ->groupBy('utm_campaign', 'utm_source', 'utm_medium')
            ->orderByDesc('visitors')->limit(15)->get();
    }

    /**
     * Product engagement: views, viewers, time, cart adds, WhatsApp, enquiries.
     */
    public function products(int $limit = 20): Collection
    {
        $events = Event::whereBetween(...$this->between('events.created_at'))->whereNotNull('product_id')
            ->selectRaw("product_id,
                sum(case when type = 'product_view' then 1 else 0 end) as views,
                count(distinct case when type = 'product_view' then visitor_id end) as viewers,
                sum(case when type = 'product_view' then coalesce(duration, 0) else 0 end) as seconds,
                sum(case when type in ('add_to_cart', 'inquiry_open') then 1 else 0 end) as cart,
                sum(case when type in ('whatsapp_click', 'call_click') then 1 else 0 end) as contacts")
            ->groupBy('product_id')->get()->keyBy('product_id');

        $enquiries = LeadItem::whereNotNull('product_id')
            ->whereHas('lead', fn ($q) => $q->where('status', '!=', 'spam')->whereBetween(...$this->between('created_at')))
            ->selectRaw('product_id, count(distinct lead_id) as n, sum(quantity) as qty')
            ->groupBy('product_id')->get()->keyBy('product_id');

        $ids = $events->keys()->merge($enquiries->keys())->unique();
        $products = \App\Models\Product::whereIn('id', $ids)->with('category:id,name')->get(['id', 'name', 'slug', 'category_id'])->keyBy('id');

        return $ids->map(function ($id) use ($events, $enquiries, $products) {
            $e = $events[$id] ?? null;
            $viewers = (int) ($e->viewers ?? 0);
            $leads = (int) ($enquiries[$id]->n ?? 0);

            return [
                'product' => $products[$id] ?? null,
                'views' => (int) ($e->views ?? 0),
                'viewers' => $viewers,
                'avg_seconds' => $e && $e->views ? intdiv((int) $e->seconds, (int) $e->views) : 0,
                'cart' => (int) ($e->cart ?? 0),
                'contacts' => (int) ($e->contacts ?? 0),
                'enquiries' => $leads,
                'qty' => (int) ($enquiries[$id]->qty ?? 0),
                'conversion' => $viewers ? round($leads / $viewers * 100, 1) : 0.0,
            ];
        })->filter(fn ($r) => $r['product'])->sortByDesc(fn ($r) => [$r['views'], $r['enquiries']])->take($limit)->values();
    }

    public function categories(): Collection
    {
        return Event::whereBetween(...$this->between('events.created_at'))
            ->where('events.type', 'product_view')
            ->join('products', 'products.id', '=', 'events.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw('categories.name as name, count(*) as views, count(distinct events.visitor_id) as viewers')
            ->groupBy('categories.name')
            ->orderByDesc('views')->get();
    }

    public function searches(int $limit = 12): Collection
    {
        return Event::where('type', 'search')->whereBetween(...$this->between('created_at'))
            ->selectRaw('LOWER(value) as term, count(*) as n, count(distinct visitor_id) as people')
            ->groupBy('term')->orderByDesc('n')->limit($limit)->get();
    }

    /**
     * Where enquiries come from (from the address people type in forms).
     */
    public function locations(): array
    {
        $base = fn () => Lead::where('status', '!=', 'spam')->whereBetween(...$this->between('created_at'));

        return [
            // Alias must not be "name": leads has a name column and GROUP BY would pick that.
            'states' => $base()->selectRaw("COALESCE(NULLIF(TRIM(state), ''), 'Not given') as place, count(*) as n")->groupBy('place')->orderByDesc('n')->limit(12)->get(),
            'cities' => $base()->whereNotNull('city')->where('city', '!=', '')
                ->selectRaw('city as place, MAX(state) as state, count(*) as n')->groupBy('city')->orderByDesc('n')->limit(12)->get(),
        ];
    }

    /**
     * Which products are asked about in which state (from enquiry items).
     */
    public function productsByState(int $limit = 15): Collection
    {
        return LeadItem::query()
            ->join('leads', 'leads.id', '=', 'lead_items.lead_id')
            ->where('leads.status', '!=', 'spam')
            ->whereBetween('leads.created_at', [$this->from, $this->to])
            ->whereNotNull('leads.state')->where('leads.state', '!=', '')
            ->selectRaw('leads.state as place, lead_items.product_name as product, count(distinct leads.id) as n, sum(lead_items.quantity) as qty')
            ->groupBy('leads.state', 'lead_items.product_name')
            ->orderByDesc('n')->limit($limit)->get();
    }

    /**
     * Visitors who started a form but never sent one in the period.
     *
     * @return array{started: int, sent: int, abandoned: int}
     */
    public function forms(): array
    {
        $started = Event::where('type', 'form_start')->whereBetween(...$this->between('created_at'))->distinct()->pluck('visitor_id');
        $sent = $started->isEmpty() ? collect() : Event::where('type', 'lead')->whereIn('visitor_id', $started)->where('created_at', '>=', $this->from)->distinct()->pluck('visitor_id');

        return ['started' => $started->count(), 'sent' => $sent->count(), 'abandoned' => $started->count() - $sent->count()];
    }

    public function leadTypes(): Collection
    {
        return Lead::where('status', '!=', 'spam')->whereBetween(...$this->between('created_at'))
            ->selectRaw('type, count(*) as n')->groupBy('type')->orderByDesc('n')->get();
    }

    /**
     * New visitors (first seen in the period) vs returning ones.
     *
     * @return array{new: int, returning: int, devices: Collection}
     */
    public function audience(): array
    {
        $ids = Visit::whereBetween(...$this->between('started_at'))->distinct()->pluck('visitor_id');
        $new = $ids->isEmpty() ? 0 : Visitor::whereIn('id', $ids)->where('first_seen_at', '>=', $this->from)->count();

        return [
            'new' => $new,
            'returning' => $ids->count() - $new,
            'devices' => Visit::whereBetween(...$this->between('started_at'))
                ->selectRaw("COALESCE(device, 'unknown') as name, count(*) as n")->groupBy('name')->orderByDesc('n')->get(),
        ];
    }

    /**
     * Tracked links sent in the period, per channel.
     */
    public function links(): Collection
    {
        $links = TrackedLink::whereBetween(...$this->between('created_at'))->get(['id', 'channel', 'customer_id', 'opens_count', 'first_opened_at']);

        return $links->groupBy('channel')->map(function (Collection $rows, $channel) {
            $opened = $rows->where('opens_count', '>', 0);
            // "Led to an enquiry": the customer sent a lead after first opening the link.
            $converted = $opened->filter(fn ($l) => $l->customer_id && Lead::where('customer_id', $l->customer_id)
                ->where('status', '!=', 'spam')->where('created_at', '>=', $l->first_opened_at)->exists())->count();

            return [
                'channel' => TrackedLink::CHANNELS[$channel] ?? ucfirst($channel),
                'sent' => $rows->count(),
                'opened' => $opened->count(),
                'open_rate' => round($opened->count() / $rows->count() * 100, 1),
                'enquired' => $converted,
            ];
        })->sortByDesc('sent')->values();
    }

    /**
     * Customers active on the site in the last 7 days, most engaged first — call them now.
     */
    public static function hotCustomers(int $limit = 10): Collection
    {
        $since = now()->subDays(7);

        $rows = Event::where('events.created_at', '>=', $since)
            ->join('visitors', 'visitors.id', '=', 'events.visitor_id')
            ->whereNotNull('visitors.customer_id')
            ->selectRaw("visitors.customer_id as customer_id,
                sum(case events.type when 'lead' then 10 when 'add_to_cart' then 5 when 'inquiry_open' then 5 when 'whatsapp_click' then 4 when 'call_click' then 4
                    when 'link_open' then 3 when 'product_view' then 1 else 0 end) as score,
                count(distinct events.visit_id) as visits, max(events.created_at) as last_at")
            ->groupBy('visitors.customer_id')
            ->orderByDesc('score')->limit($limit)->get();

        $customers = Customer::whereIn('id', $rows->pluck('customer_id'))->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'customer' => $customers[$r->customer_id] ?? null,
            'score' => (int) $r->score,
            'visits' => (int) $r->visits,
            'last_at' => \Illuminate\Support\Carbon::parse($r->last_at),
        ])->filter(fn ($r) => $r['customer'])->values();
    }

    /**
     * Open enquiries whose customer has gone quiet for 14+ days — send them a link.
     */
    public static function silentCustomers(int $limit = 10): Collection
    {
        $quiet = now()->subDays(14);

        return Customer::query()
            ->whereHas('leads', fn ($q) => $q->whereIn('status', ['new', 'contacted', 'quoted']))
            ->where('last_lead_at', '<', $quiet)
            ->withMax('visitors as last_seen_at', 'last_seen_at')
            ->get()
            ->filter(fn ($c) => ! $c->last_seen_at || \Illuminate\Support\Carbon::parse($c->last_seen_at)->lt($quiet))
            ->sortBy('last_lead_at')
            ->take($limit)
            ->values();
    }

    public static function delta(int|float $current, int|float $previous): ?float
    {
        if (! $previous) {
            return $current ? null : 0.0;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }
}
