<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Visitor;
use App\Support\Journey;
use Illuminate\Http\Request;

class VisitorController extends Controller
{
    public function index(Request $request)
    {
        $visitors = Visitor::query()
            ->with('customer:id,name,company')
            ->when($request->query('who') === 'known', fn ($q) => $q->whereNotNull('customer_id'))
            ->when($request->query('who') === 'anonymous', fn ($q) => $q->whereNull('customer_id'))
            ->when($request->query('who') === 'returning', fn ($q) => $q->where('visits_count', '>', 1))
            ->when($request->filled('source'), fn ($q) => $q->where('first_source', $request->query('source')))
            ->where('pageviews_count', '>', 0)
            ->orderByDesc('last_seen_at')
            ->paginate(40)
            ->withQueryString();

        // Most-viewed product per visitor on this page, in one query.
        $topProducts = Event::whereIn('visitor_id', $visitors->pluck('id'))
            ->where('type', 'product_view')
            ->selectRaw('visitor_id, product_id, count(*) as views')
            ->groupBy('visitor_id', 'product_id')
            ->with('product:id,name')
            ->get()
            ->groupBy('visitor_id')
            ->map(fn ($rows) => $rows->sortByDesc('views')->first());

        return view('admin.visitors.index', [
            'visitors' => $visitors,
            'topProducts' => $topProducts,
            'sources' => Visitor::whereNotNull('first_source')->distinct()->orderBy('first_source')->pluck('first_source'),
            'online' => Visitor::where('last_seen_at', '>=', now()->subMinutes(5))->count(),
        ]);
    }

    public function show(Visitor $visitor)
    {
        if ($visitor->customer_id) {
            return redirect()->route('admin.customers.show', $visitor->customer_id);
        }

        $ids = [$visitor->id];

        return view('admin.visitors.show', [
            'visitor' => $visitor,
            'stats' => Journey::stats($ids),
            'visits' => Journey::visits($ids),
            'interests' => Journey::interests($ids),
        ]);
    }
}
