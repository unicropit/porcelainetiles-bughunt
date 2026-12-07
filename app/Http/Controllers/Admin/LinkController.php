<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Models\TrackedLink;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LinkController extends Controller
{
    private const PAGES = ['/' => 'Home page', '/products' => 'All products', '/contact' => 'Contact / enquiry form', '/about' => 'About us'];

    public function index(Request $request)
    {
        $links = TrackedLink::query()
            ->with(['customer:id,name,company', 'creator:id,name', 'product:id,name,slug'])
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->query('channel')))
            ->when($request->query('status') === 'opened', fn ($q) => $q->where('opens_count', '>', 0))
            ->when($request->query('status') === 'unopened', fn ($q) => $q->where('opens_count', 0))
            ->when($request->query('type') === 'personal', fn ($q) => $q->whereNotNull('customer_id'))
            ->when($request->query('type') === 'campaign', fn ($q) => $q->whereNull('customer_id'))
            ->when($request->query('mine'), fn ($q) => $q->where('created_by', $request->user()->id))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $byChannel = TrackedLink::selectRaw('channel, count(*) as sent, sum(case when opens_count > 0 then 1 else 0 end) as opened')
            ->groupBy('channel')
            ->get()
            ->keyBy('channel');

        return view('admin.links.index', [
            'links' => $links,
            'byChannel' => $byChannel,
            'targets' => $this->targets(),
        ]);
    }

    public function show(TrackedLink $link, Settings $settings)
    {
        $link->load(['customer', 'lead', 'product', 'creator', 'opens.visitor']);

        return view('admin.links.show', [
            'link' => $link,
            'message' => $link->message((string) $settings->get('link_message')),
        ]);
    }

    public function store(Request $request, Settings $settings)
    {
        $data = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'lead_id' => 'nullable|exists:leads,id',
            'target' => 'required|string|max:200',
            'channel' => ['required', Rule::in(array_keys(TrackedLink::CHANNELS))],
            'note' => 'nullable|string|max:190',
            'label' => 'nullable|string|max:190',
            'expires_days' => 'nullable|integer|min:0|max:3650',
        ]);

        [$path, $label, $productId] = $this->resolveTarget($data['target']);
        abort_unless($path, 422, 'Choose a product or page to link to.');

        $customerId = $data['customer_id'] ?? (isset($data['lead_id']) ? Lead::whereKey($data['lead_id'])->value('customer_id') : null);
        $days = (int) ($data['expires_days'] ?? $settings->get('link_expiry_days', 30));

        $link = TrackedLink::create([
            'code' => TrackedLink::newCode(),
            'customer_id' => $customerId,
            'lead_id' => $data['lead_id'] ?? null,
            'product_id' => $productId,
            'created_by' => $request->user()->id,
            'target_path' => $path,
            'label' => ($data['label'] ?? null) ?: $label,
            'channel' => $data['channel'],
            'note' => $data['note'] ?? null,
            'expires_at' => $days > 0 ? now()->addDays($days) : null,
        ]);

        return redirect()->route('admin.links.show', $link)->with('status', 'Link created — send it with one of the buttons below.');
    }

    public function expire(TrackedLink $link)
    {
        $link->update(['expires_at' => now()]);

        return back()->with('status', 'Link switched off. Opening it now only shows the page, without linking to the customer.');
    }

    /**
     * Link destinations for the picker: key pages, categories and products.
     *
     * @return array<string, array<string, string>>
     */
    public static function targets(): array
    {
        $groups = [
            'Pages' => collect(self::PAGES)->mapWithKeys(fn ($label, $path) => ["page:{$path}" => $label])->all(),
            'Categories' => Category::active()->ordered()->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => ["category:{$id}" => $n])->all(),
        ];

        Product::visible()->with('category:id,name')->orderBy('name')->get(['id', 'name', 'category_id'])
            ->groupBy(fn ($p) => 'Products — '.$p->category->name)
            ->sortKeys()
            ->each(function ($products, $group) use (&$groups) {
                $groups[$group] = $products->mapWithKeys(fn ($p) => ["product:{$p->id}" => $p->name])->all();
            });

        return $groups;
    }

    /**
     * @return array{0: ?string, 1: string, 2: ?int} path, label, product id
     */
    private function resolveTarget(string $target): array
    {
        [$kind, $value] = array_pad(explode(':', $target, 2), 2, '');

        return match ($kind) {
            'product' => ($p = Product::visible()->find((int) $value)) ? [parse_url($p->url(), PHP_URL_PATH), $p->name, $p->id] : [null, '', null],
            'category' => ($c = Category::active()->find((int) $value)) ? ['/category/'.$c->slug, $c->name, null] : [null, '', null],
            'page' => isset(self::PAGES[$value]) ? [$value, self::PAGES[$value], null] : [null, '', null],
            default => [null, '', null],
        };
    }
}
