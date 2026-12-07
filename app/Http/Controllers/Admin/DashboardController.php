<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Visit;
use App\Models\Visitor;
use App\Models\Lead;
use App\Models\LinkOpen;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Support\Settings;

class DashboardController extends Controller
{
    public function __invoke(Settings $settings)
    {
        // Settings an admin should fill in before launch.
        $checklist = [
            'Logo uploaded' => (bool) $settings->get('logo'),
            'Phone number' => (bool) $settings->get('phone_primary'),
            'WhatsApp number' => (bool) $settings->get('whatsapp_number'),
            'Sales email' => (bool) $settings->get('email_sales'),
            'Address' => (bool) $settings->get('address'),
            'Google Maps location' => (bool) $settings->get('map_embed_url'),
        ];

        return view('admin.dashboard', [
            'checklist' => $checklist,
            'recentLeads' => rescue(fn () => Lead::where('status', '!=', 'spam')->with('items:id,lead_id,product_name')->latest()->limit(6)->get(), collect(), report: false),
            'traffic' => rescue(fn () => [
                'online' => Visitor::where('last_seen_at', '>=', now()->subMinutes(5))->count(),
                'today' => Visit::where('started_at', '>=', today())->distinct('visitor_id')->count('visitor_id'),
                'top' => Event::where('type', 'product_view')->where('created_at', '>=', now()->subDays(7))
                    ->selectRaw('product_id, count(*) as views')->groupBy('product_id')->orderByDesc('views')->limit(5)
                    ->with('product:id,name,slug')->get(),
            ], ['online' => 0, 'today' => 0, 'top' => collect()], report: false),
            'linkOpens' => rescue(fn () => LinkOpen::with('link.customer:id,name')->where('expired', false)->latest('opened_at')->limit(5)->get(), collect(), report: false),
            'myFollowUps' => rescue(fn () => \App\Models\FollowUp::open()->where('user_id', auth()->id())->where('due_at', '<=', now()->endOfDay())
                ->with(['lead:id,reference,name', 'customer:id,name'])->orderBy('due_at')->limit(8)->get(), collect(), report: false),
            'stats' => [
                'new_leads' => rescue(fn () => Lead::where('status', 'new')->count(), 0, report: false),
                'leads_week' => rescue(fn () => Lead::where('status', '!=', 'spam')->where('created_at', '>=', now()->subDays(7))->count(), 0, report: false),
                'products' => rescue(fn () => Product::where('is_active', true)->count(), 0, report: false),
                'no_photo' => rescue(fn () => Product::where('is_active', true)->whereNull('image')->count(), 0, report: false),
                'categories' => rescue(fn () => Category::count(), 0, report: false),
                'pages' => Page::count(),
                'users' => User::count(),
            ],
        ]);
    }
}
