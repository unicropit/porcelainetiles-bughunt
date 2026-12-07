<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\CampaignResolver;
use App\Support\Recommendations;
use App\Support\Tracker;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        // Hero = campaign banner for this visitor, else the default slides (requirements 3.3).
        $campaign = rescue(fn () => CampaignResolver::current($request), null, report: false);
        $banners = rescue(fn () => CampaignResolver::banners($request), collect(), report: false);
        if ($campaign) {
            rescue(fn () => app(Tracker::class)->record($request, 'campaign_view', ['value' => 'campaign:'.$campaign->id]), report: false);
            rescue(fn () => $campaign->increment('views'), report: false);
        }

        // Product rows (requirements 4): most inquired first, then trending and recommended for this visitor.
        $top = rescue(fn () => Recommendations::topInquired(8), collect(), report: false);
        $trending = rescue(fn () => Recommendations::trending(8, $top->pluck('id')->all()), collect(), report: false);
        $recommended = rescue(fn () => Recommendations::forVisitor($request, 8, $top->pluck('id')->all()), collect(), report: false);

        return view('site.home', [
            'campaign' => $campaign,
            'banners' => $banners,
            'top' => $top,
            'trending' => $trending,
            'recommended' => $recommended,
            'featured' => $top,
        ]);
    }
}
