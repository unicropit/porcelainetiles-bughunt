<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SeoChecker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeoCheckController extends Controller
{
    public function index(Request $request)
    {
        $items = SeoChecker::scan();
        $type = $request->query('type');
        if (in_array($type, ['product', 'category', 'page', 'post'], true)) {
            $items = $items->where('type', $type)->values();
        }
        $level = $request->query('level');
        if (in_array($level, ['error', 'warn'], true)) {
            $items = $items->filter(fn ($i) => collect($i['issues'])->contains('level', $level))->values();
        }

        return view('admin.seo', [
            'items' => $items,
            'totals' => ['error' => $items->sum(fn ($i) => collect($i['issues'])->where('level', 'error')->count()), 'warn' => $items->sum(fn ($i) => collect($i['issues'])->where('level', 'warn')->count())],
            'broken' => DB::table('broken_links')->orderBy('source_type')->orderBy('source_label')->get(),
            'brokenChecked' => DB::table('broken_links')->max('checked_at') ?? (is_file(storage_path('app/links-checked')) ? date('Y-m-d H:i:s', filemtime(storage_path('app/links-checked'))) : null),
        ]);
    }

    public function links()
    {
        $count = SeoChecker::scanLinks();
        @touch(storage_path('app/links-checked'));

        return back()->with($count ? 'error' : 'status', $count ? "{$count} broken link(s) found — see the list below." : 'No broken links found.');
    }
}
