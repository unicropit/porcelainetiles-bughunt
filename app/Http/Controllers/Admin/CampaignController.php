<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Event;
use App\Models\Product;
use App\Support\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * Admin → Campaigns (requirements 7): who sees which banners, offer and recommended products,
 * where and when. The highest-priority matching campaign wins; no match = default banners.
 */
class CampaignController extends Controller
{
    public function index()
    {
        $campaigns = Campaign::withCount('banners')->orderByDesc('is_active')->orderByDesc('priority')->orderBy('name')->get();
        $clicks = Event::where('type', 'banner_click')->where('value', 'like', 'campaign:%')
            ->selectRaw('value, count(*) as n')->groupBy('value')->pluck('n', 'value');

        return view('admin.campaigns.index', ['campaigns' => $campaigns, 'clicks' => $clicks]);
    }

    public function create()
    {
        return view('admin.campaigns.form', $this->formData(new Campaign(['is_active' => true, 'priority' => 10])));
    }

    public function store(Request $request)
    {
        $campaign = Campaign::create($this->validated($request));
        $this->changed("Campaign “{$campaign->name}” created.");

        return redirect()->route('admin.campaigns.edit', $campaign)->with('status', 'Campaign created. Now add its banners.');
    }

    public function edit(Campaign $campaign)
    {
        return view('admin.campaigns.form', $this->formData($campaign->load('banners')));
    }

    public function update(Request $request, Campaign $campaign)
    {
        $campaign->update($this->validated($request));
        $this->changed("Campaign “{$campaign->name}” updated.");

        return back()->with('status', 'Campaign saved.');
    }

    public function duplicate(Campaign $campaign)
    {
        $copy = $campaign->replicate(['views', 'leads']);
        $copy->name = mb_substr($campaign->name.' (copy)', 0, 120);
        $copy->is_active = false;
        $copy->save();
        foreach ($campaign->banners as $banner) {
            $copy->banners()->create($banner->replicate()->only($banner->getFillable()));
        }
        $this->changed("Campaign “{$campaign->name}” duplicated.");

        return redirect()->route('admin.campaigns.edit', $copy)->with('status', 'Copy created (switched off). Adjust and switch it on.');
    }

    public function destroy(Campaign $campaign)
    {
        $campaign->banners()->delete();
        $campaign->delete();
        $this->changed("Campaign “{$campaign->name}” deleted.");

        return redirect()->route('admin.campaigns.index')->with('status', 'Campaign deleted.');
    }

    private function formData(Campaign $campaign): array
    {
        return [
            'campaign' => $campaign,
            'products' => Product::visible()->orderBy('name')->get(['id', 'name']),
            'states' => config('tiles.indian_states', []),
        ];
    }

    private function validated(Request $request): array
    {
        $list = fn (string $key) => array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string) $request->input($key)))));
        $request->merge([
            'countries' => array_map('strtoupper', $list('countries_text')),
            'cities' => $list('cities_text'),
        ]);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'priority' => 'required|integer|min:0|max:1000',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'countries' => 'array|max:50',
            'countries.*' => 'string|size:2',
            'states' => 'nullable|array|max:40',
            'states.*' => 'string|max:60',
            'cities' => 'array|max:100',
            'cities.*' => 'string|max:60',
            'audience' => 'nullable|array',
            'audience.*' => Rule::in(array_keys(Campaign::AUDIENCES)),
            'days' => 'nullable|array',
            'days.*' => Rule::in(array_map('strval', array_keys(Campaign::DAYS))),
            'time_from' => ['nullable', 'date_format:H:i'],
            'time_to' => ['nullable', 'date_format:H:i'],
            'offer_text' => 'nullable|string|max:160',
            'lead_banner_text' => 'nullable|string|max:160',
            'recommended_product_ids' => 'nullable|array|max:4',
            'recommended_product_ids.*' => 'integer|exists:products,id',
        ], ['recommended_product_ids.max' => 'Pick up to 4 recommended products.']);

        foreach (['countries', 'states', 'cities', 'audience', 'days', 'recommended_product_ids'] as $key) {
            $data[$key] = ! empty($data[$key]) ? array_values($data[$key]) : null;
        }
        $data['days'] = $data['days'] ? array_map('intval', $data['days']) : null;
        $data['recommended_product_ids'] = $data['recommended_product_ids'] ? array_map('intval', $data['recommended_product_ids']) : null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function changed(string $what): void
    {
        Cache::forget('campaigns:active');
        AuditLog::record('campaign.changed', $what);
    }
}
