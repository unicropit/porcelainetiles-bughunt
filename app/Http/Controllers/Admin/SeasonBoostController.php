<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\SeasonBoost;
use Illuminate\Http\Request;

/** Season / festival calendar (requirements 18.2): lifts chosen collections in recommendations during a window. */
class SeasonBoostController extends Controller
{
    public function index()
    {
        return view('admin.season-boosts.index', [
            'boosts' => SeasonBoost::orderBy('starts_md')->get(),
            'categories' => Category::pluck('name', 'id'),
        ]);
    }

    public function create()
    {
        return view('admin.season-boosts.form', $this->formData(new SeasonBoost(['is_active' => true, 'boost' => 20, 'starts_md' => now()->format('m-d'), 'ends_md' => now()->addMonth()->format('m-d')])));
    }

    public function store(Request $request)
    {
        SeasonBoost::create($this->validated($request));

        return redirect()->route('admin.season-boosts.index')->with('status', 'Season added. Recommendations use it from the next daily refresh.');
    }

    public function edit(SeasonBoost $seasonBoost)
    {
        return view('admin.season-boosts.form', $this->formData($seasonBoost));
    }

    public function update(Request $request, SeasonBoost $seasonBoost)
    {
        $seasonBoost->update($this->validated($request));

        return redirect()->route('admin.season-boosts.index')->with('status', 'Season saved.');
    }

    public function destroy(SeasonBoost $seasonBoost)
    {
        $seasonBoost->delete();

        return redirect()->route('admin.season-boosts.index')->with('status', 'Season deleted.');
    }

    private function formData(SeasonBoost $boost): array
    {
        return [
            'boost' => $boost,
            'categories' => Category::ordered()->get(['id', 'name']),
            'products' => Product::visible()->orderBy('name')->get(['id', 'name']),
            'states' => config('tiles.indian_states', []),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'starts_md' => ['required', 'regex:/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/'],
            'ends_md' => ['required', 'regex:/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/'],
            'regions' => 'nullable|array|max:40',
            'regions.*' => 'string|max:60',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
            'product_ids' => 'nullable|array|max:40',
            'product_ids.*' => 'integer|exists:products,id',
            'boost' => 'required|numeric|min:1|max:200',
        ], ['starts_md.regex' => 'Use MM-DD, e.g. 10-01.', 'ends_md.regex' => 'Use MM-DD, e.g. 11-15.']);

        foreach (['regions', 'category_ids', 'product_ids'] as $key) {
            $data[$key] = ! empty($data[$key]) ? array_values($key === 'regions' ? $data[$key] : array_map('intval', $data[$key])) : null;
        }
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
