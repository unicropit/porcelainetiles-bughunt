<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Analytics;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public const RANGES = ['today' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months'];

    public function index(Request $request)
    {
        $a = $this->analytics($request);
        $kpis = $a->kpis();
        $prev = $a->previous()->kpis();

        return view('admin.analytics.index', [
            'a' => $a,
            'range' => $this->rangeKey($request),
            'ranges' => self::RANGES,
            'kpis' => $kpis,
            'deltas' => collect($kpis)->map(fn ($v, $k) => Analytics::delta($v, $prev[$k] ?? 0))->all(),
            'daily' => $a->daily(),
            'funnel' => $a->funnel(),
            'sources' => $a->sources(),
            'campaigns' => $a->campaigns(),
            'products' => $a->products(),
            // Not "categories": the admin view composer already shares that name (the menu list).
            'categoryStats' => $a->categories(),
            'searches' => $a->searches(),
            'locations' => $a->locations(),
            'leadTypes' => $a->leadTypes(),
            'productsByState' => $a->productsByState(),
            'forms' => $a->forms(),
            'audience' => $a->audience(),
            'links' => $a->links(),
            'hot' => Analytics::hotCustomers(),
            'silent' => Analytics::silentCustomers(),
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $a = $this->analytics($request);

        [$header, $rows] = match ($report) {
            'daily' => [
                ['Date', 'Visitors', 'Enquiries'],
                collect($a->daily())->map(fn ($r) => [$r['date'], $r['visitors'], $r['leads']]),
            ],
            'products' => [
                ['Product', 'Category', 'Views', 'Unique viewers', 'Avg time (s)', 'Cart adds', 'WhatsApp/call clicks', 'Enquiries', 'Qty requested', 'Viewer → enquiry %'],
                $a->products(500)->map(fn ($r) => [$r['product']->name, $r['product']->category?->name, $r['views'], $r['viewers'], $r['avg_seconds'], $r['cart'], $r['contacts'], $r['enquiries'], $r['qty'], $r['conversion']]),
            ],
            'sources' => [
                ['Source', 'Visits', 'Visitors', 'Enquiries', 'Visitor → enquiry %'],
                $a->sources()->map(fn ($r) => [$r['source'], $r['visits'], $r['visitors'], $r['leads'], $r['conversion']]),
            ],
            'locations' => [
                ['State', 'Enquiries'],
                $a->locations()['states']->map(fn ($r) => [$r->place, $r->n]),
            ],
            default => abort(404),
        };

        $name = "analytics-{$report}-{$a->from->toDateString()}-to-{$a->to->toDateString()}.csv";

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => LeadController::csvSafe((string) $v), $row));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function analytics(Request $request): Analytics
    {
        return Analytics::forRange($this->rangeKey($request), $request->query('from'), $request->query('to'));
    }

    private function rangeKey(Request $request): string
    {
        $range = (string) $request->query('range', '30');

        return $range === 'custom' || isset(self::RANGES[$range]) ? $range : '30';
    }
}
