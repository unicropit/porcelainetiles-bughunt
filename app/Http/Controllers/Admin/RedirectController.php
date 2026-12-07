<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MissingPath;
use App\Models\Redirect;
use Illuminate\Http\Request;

class RedirectController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        return view('admin.redirects.index', [
            'redirects' => Redirect::query()
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('from_path', 'like', "%{$search}%")->orWhere('to_url', 'like', "%{$search}%")))
                ->orderByDesc('hits')->orderBy('from_path')->paginate(50)->withQueryString(),
            'missing' => MissingPath::whereNotIn('path', Redirect::select('from_path'))
                ->where('last_hit_at', '>=', now()->subDays(60))
                ->orderByDesc('hits')->limit(25)->get(),
            'total' => Redirect::count(),
            'search' => $search,
        ]);
    }

    /**
     * One redirect per line: "old-address new-address" (space, tab, comma or -> between them).
     * Adding an old address again replaces its target.
     */
    public function store(Request $request)
    {
        $data = $request->validate(['lines' => 'required|string|max:200000']);

        $saved = 0;
        $problems = [];
        foreach (preg_split('/\R/', $data['lines']) as $n => $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $parts = preg_split('/\s*(?:->|=>|,|;|\t|\s)\s*/', $line, 2);
            [$from, $to] = array_pad($parts, 2, '');
            $from = Redirect::normalize($from);
            $to = trim($to);

            if ($from === '/' || $to === '') {
                $problems[] = 'Line '.($n + 1).': needs an old address and a new one.';
                continue;
            }
            if (! preg_match('#^(https?://|/)#i', $to)) {
                $to = '/'.$to;
            }
            if (strlen($from) > 255 || strlen($to) > 500 || preg_match('#^(javascript|data):#i', $to)) {
                $problems[] = 'Line '.($n + 1).': address is too long or not allowed.';
                continue;
            }
            if (Redirect::normalize($to) === $from) {
                $problems[] = 'Line '.($n + 1).': old and new address are the same.';
                continue;
            }

            Redirect::updateOrCreate(['from_path' => $from], ['to_url' => $to]);
            $saved++;
        }

        $message = $saved === 1 ? '1 redirect saved.' : "{$saved} redirects saved.";

        return redirect()->route('admin.redirects.index')
            ->with('status', $message)
            ->withErrors($problems ? ['lines' => implode(' ', array_slice($problems, 0, 10))] : []);
    }

    public function destroy(Redirect $redirect)
    {
        $redirect->delete();

        return back()->with('status', 'Redirect removed.');
    }
}
