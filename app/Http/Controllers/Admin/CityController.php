<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\CityTemplate;
use App\Models\Event;
use App\Models\Lead;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin → City pages (requirements 22): city master list, CSV import, templates and the per-city report. */
class CityController extends Controller
{
    public function index(Request $request)
    {
        $since = now()->subDays(30);
        $slugOf = fn (?string $path) => preg_match('/-supplier-in-([a-z0-9-]+)/', (string) $path, $m) ? $m[1] : null;

        $views = Event::where('type', 'page_view')->where('created_at', '>=', $since)->where('path', 'like', '%-supplier-in-%')
            ->selectRaw('path, count(*) as n')->groupBy('path')->get()
            ->groupBy(fn ($r) => $slugOf($r->path))->map->sum('n');
        $leads = Lead::where('created_at', '>=', $since)->where('status', '!=', 'spam')->where('page_url', 'like', '%-supplier-in-%')
            ->get(['page_url'])->groupBy(fn ($l) => $slugOf($l->page_url))->map->count();

        $cities = City::query()
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('state', 'like', "%{$t}%")))
            ->orderBy('state')->orderBy('sort')->orderBy('name')->get();

        return view('admin.cities.index', [
            'cities' => $cities,
            'views' => $views,
            'leads' => $leads,
            'templates' => CityTemplate::with('category:id,name,is_active')->orderBy('keyword')->get(),
            'pageCount' => $cities->where('is_active', true)->count() * CityTemplate::where('is_active', true)->count(),
        ]);
    }

    public function create()
    {
        return view('admin.cities.form', ['city' => new City(['is_active' => true, 'country' => 'IN']), 'others' => City::orderBy('name')->pluck('name', 'slug')]);
    }

    public function store(Request $request)
    {
        $city = City::create($this->validated($request));
        $this->image($request, $city);

        return redirect()->route('admin.cities.index')->with('status', "{$city->name} added — its pages are live for every active template.");
    }

    public function edit(City $city)
    {
        return view('admin.cities.form', ['city' => $city, 'others' => City::whereKeyNot($city->id)->orderBy('name')->pluck('name', 'slug'), 'templates' => CityTemplate::where('is_active', true)->get()]);
    }

    public function update(Request $request, City $city)
    {
        $oldSlug = $city->slug;
        $city->update($this->validated($request, $city));
        $this->image($request, $city);
        if ($oldSlug !== $city->slug) {
            foreach (CityTemplate::all() as $t) {
                City::addRedirectFor("/{$t->slug}-supplier-in-{$oldSlug}", "/{$t->slug}-supplier-in-{$city->slug}");
            }
            City::addRedirectFor("/cities/{$oldSlug}", "/cities/{$city->slug}");
        }

        return redirect()->route('admin.cities.index')->with('status', "{$city->name} saved.");
    }

    public function destroy(City $city)
    {
        Uploads::delete($city->image);
        $city->delete();

        return redirect()->route('admin.cities.index')->with('status', 'City deleted. Its pages now return “not found”; add redirects if they had traffic.');
    }

    /** CSV import: name, state, delivery_time, nearby (semicolon separated), phone, areas, featured, active. Existing cities (by slug) are updated. */
    public function import(Request $request)
    {
        $request->validate(['csv' => 'required|file|mimes:csv,txt|max:1024']);
        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        $header = array_map(fn ($h) => Str::snake(trim(strtolower((string) $h))), (array) fgetcsv($handle));
        if (! in_array('name', $header, true)) {
            return back()->with('error', 'The first row must be a header with at least a "name" column.');
        }

        $created = $updated = 0;
        $errors = [];
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $r = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
            $name = trim((string) $r['name']);
            if ($name === '' || mb_strlen($name) > 100) {
                $errors[] = "Row {$line}: missing or too long name.";

                continue;
            }
            $slug = Str::slug($r['slug'] ?? '' ?: $name);
            $values = array_filter([
                'name' => $name,
                'state' => isset($r['state']) ? Str::limit(trim($r['state']), 100, '') : null,
                'delivery_time' => isset($r['delivery_time']) ? Str::limit(trim($r['delivery_time']), 60, '') : null,
                'phone' => isset($r['phone']) ? Str::limit(trim($r['phone']), 30, '') : null,
                'areas' => isset($r['areas']) ? Str::limit(trim($r['areas']), 500, '') : null,
                'nearby' => isset($r['nearby']) && trim($r['nearby']) !== '' ? array_values(array_filter(array_map(fn ($n) => Str::slug(trim($n)), explode(';', $r['nearby'])))) : null,
            ], fn ($v) => $v !== null && $v !== '');
            foreach (['featured' => 'is_featured', 'active' => 'is_active'] as $col => $field) {
                if (isset($r[$col]) && trim((string) $r[$col]) !== '') {
                    $values[$field] = in_array(strtolower(trim($r[$col])), ['1', 'yes', 'y', 'true'], true);
                }
            }

            $city = City::where('slug', $slug)->first();
            if ($city) {
                $city->update($values);
                $updated++;
            } else {
                City::create($values + ['slug' => $slug, 'country' => 'IN', 'is_active' => $values['is_active'] ?? true]);
                $created++;
            }
            if ($created + $updated >= 5000) {
                $errors[] = 'Stopped at 5,000 rows.';
                break;
            }
        }
        fclose($handle);

        return back()->with('status', "Import done: {$created} added, {$updated} updated.".($errors ? ' '.implode(' ', array_slice($errors, 0, 5)) : ''));
    }

    public function editTemplate(CityTemplate $template)
    {
        return view('admin.cities.template', ['template' => $template->load('category'), 'sample' => City::active()->first()]);
    }

    public function updateTemplate(Request $request, CityTemplate $template)
    {
        $data = $request->validate([
            'keyword' => 'required|string|max:80',
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('city_templates', 'slug')->ignore($template)],
            'h1' => 'nullable|string|max:190',
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:300',
            'intros' => 'required|array|min:1|max:10',
            'intros.*' => 'nullable|string|max:600',
            'bodies' => 'required|array|min:1|max:10',
            'bodies.*' => 'nullable|string|max:20000',
            'faqs' => 'nullable|array|max:12',
            'faqs.*.q' => 'nullable|string|max:300',
            'faqs.*.a' => 'nullable|string|max:1500',
        ], ['slug.regex' => 'Use lowercase letters, numbers and dashes only.']);

        $oldSlug = $template->slug;
        $template->update([
            ...collect($data)->only(['keyword', 'slug', 'h1', 'meta_title', 'meta_description'])->all(),
            'is_active' => $request->boolean('is_active'),
            'intros' => array_values(array_filter(array_map('trim', $data['intros']))),
            'bodies' => array_values(array_filter(array_map(fn ($b) => trim((string) \App\Support\HtmlSanitizer::clean((string) $b)), $data['bodies']))),
            'faqs' => array_values(array_filter(array_map(fn ($f) => ['q' => trim(strip_tags((string) ($f['q'] ?? ''))), 'a' => trim(strip_tags((string) ($f['a'] ?? '')))], (array) ($data['faqs'] ?? [])), fn ($f) => $f['q'] !== '' && $f['a'] !== '')),
        ]);
        if ($oldSlug !== $template->slug) {
            City::addRedirectFor("/{$oldSlug}-suppliers", "/{$template->slug}-suppliers");
            foreach (City::pluck('slug') as $c) {
                City::addRedirectFor("/{$oldSlug}-supplier-in-{$c}", "/{$template->slug}-supplier-in-{$c}");
            }
        }

        return redirect()->route('admin.cities.index')->with('status', "Template for {$template->keyword} saved.");
    }

    private function validated(Request $request, ?City $city = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => ['required', 'string', 'max:120', Rule::unique('cities', 'slug')->ignore($city)],
            'state' => 'nullable|string|max:100',
            'nearby' => 'nullable|array|max:12',
            'nearby.*' => 'string|max:120',
            'areas' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:30',
            'delivery_time' => 'nullable|string|max:60',
            'intro' => 'nullable|string|max:1000',
            'faqs' => 'nullable|array|max:10',
            'faqs.*.q' => 'nullable|string|max:300',
            'faqs.*.a' => 'nullable|string|max:1500',
            'sort' => 'nullable|integer|min:0|max:100000',
            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);
        unset($data['image']);
        $data['faqs'] = array_values(array_filter(array_map(fn ($f) => ['q' => trim(strip_tags((string) ($f['q'] ?? ''))), 'a' => trim(strip_tags((string) ($f['a'] ?? '')))], (array) ($data['faqs'] ?? [])), fn ($f) => $f['q'] !== '' && $f['a'] !== '')) ?: null;
        $data['nearby'] = array_values($data['nearby'] ?? []) ?: null;
        $data['sort'] = (int) ($data['sort'] ?? 0);
        foreach (['is_active', 'is_featured', 'noindex'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }

    private function image(Request $request, City $city): void
    {
        if ($request->boolean('remove_image')) {
            Uploads::delete($city->image);
            $city->update(['image' => null]);
        }
        if ($request->hasFile('image')) {
            Uploads::delete($city->image);
            $city->update(['image' => Uploads::store($request->file('image'), 'cities', $city->slug)]);
        }
    }
}
