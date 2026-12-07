<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\TrackedLink;
use App\Support\QuotePdf;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuotationController extends Controller
{
    public function index(Request $request)
    {
        $quotations = Quotation::query()
            ->with(['lead:id,reference', 'creator:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', '%'.$request->query('q').'%')
                ->orWhere('customer_name', 'like', '%'.$request->query('q').'%')
                ->orWhere('customer_company', 'like', '%'.$request->query('q').'%')))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $totals = Quotation::selectRaw('status, count(*) as n, sum(total) as value')->groupBy('status')->get()->keyBy('status');

        return view('admin.quotations.index', ['quotations' => $quotations, 'totals' => $totals]);
    }

    public function create(Request $request, Settings $settings)
    {
        $lead = $request->filled('lead') ? Lead::with(['items.product.variants', 'customer'])->findOrFail($request->integer('lead')) : null;
        $gst = (float) $settings->get('quote_default_gst', 18);

        $quotation = new Quotation([
            'lead_id' => $lead?->id,
            'customer_id' => $lead?->customer_id,
            'customer_name' => $lead?->name,
            'customer_company' => $lead?->company,
            'customer_phone' => $lead?->phone,
            'customer_email' => $lead?->email,
            'customer_gst' => $lead?->gst_number,
            'customer_address' => $lead ? collect([$lead->city, $lead->state, $lead->pincode])->filter()->implode(', ') : null,
            'valid_until' => now()->addDays((int) $settings->get('quote_validity_days', 15)),
            'terms' => $settings->get('quote_terms'),
        ]);

        $lines = $lead ? $lead->items->map(fn ($i) => [
            'product_id' => $i->product_id, 'description' => $i->product_name, 'pack' => $i->pack,
            'quantity' => $i->quantity, 'unit' => 'nos', 'unit_price' => '', 'gst_percent' => $gst, 'hsn' => '',
        ])->all() : [];

        return view('admin.quotations.form', [
            'quotation' => $quotation,
            'lines' => $lines ?: [['product_id' => null, 'description' => '', 'pack' => '', 'quantity' => 1, 'unit' => 'nos', 'unit_price' => '', 'gst_percent' => $gst, 'hsn' => '']],
            'products' => Product::visible()->orderBy('name')->pluck('name', 'id'),
            'defaultGst' => $gst,
        ]);
    }

    public function store(Request $request, Settings $settings)
    {
        $quotation = DB::transaction(function () use ($request, $settings) {
            $data = $this->validated($request);
            $quotation = Quotation::create([
                ...$data['header'],
                'number' => Quotation::nextNumber((string) $settings->get('quote_prefix', 'Q')),
                'token' => Quotation::newToken(),
                'created_by' => $request->user()->id,
                'customer_id' => $data['header']['lead_id'] ? Lead::whereKey($data['header']['lead_id'])->value('customer_id') : null,
                'status' => 'draft',
            ]);
            $this->syncLines($quotation, $data['lines']);

            return $quotation;
        });

        return redirect()->route('admin.quotations.show', $quotation)->with('status', "Quotation {$quotation->number} saved as draft.");
    }

    public function show(Quotation $quotation)
    {
        $quotation->load(['items', 'lead', 'creator']);

        $link = TrackedLink::where('target_path', '/quote/'.$quotation->token)->latest()->first();

        return view('admin.quotations.show', ['quotation' => $quotation, 'link' => $link]);
    }

    public function edit(Quotation $quotation)
    {
        $quotation->load('items');

        return view('admin.quotations.form', [
            'quotation' => $quotation,
            'lines' => $quotation->items->map->only(['product_id', 'description', 'pack', 'hsn', 'quantity', 'unit', 'unit_price', 'gst_percent'])->all(),
            'products' => Product::visible()->orderBy('name')->pluck('name', 'id'),
            'defaultGst' => (float) app(Settings::class)->get('quote_default_gst', 18),
        ]);
    }

    public function update(Request $request, Quotation $quotation)
    {
        abort_if(in_array($quotation->status, ['declined'], true), 422, 'This quotation already has the customer\'s answer. Duplicate it to make changes.');

        DB::transaction(function () use ($request, $quotation) {
            $data = $this->validated($request);
            $quotation->update(collect($data['header'])->except('lead_id')->all());
            $this->syncLines($quotation, $data['lines']);
        });

        return redirect()->route('admin.quotations.show', $quotation)->with('status', 'Quotation updated. The customer sees the new version at the same link.');
    }

    public function duplicate(Quotation $quotation, Settings $settings)
    {
        $copy = DB::transaction(function () use ($quotation, $settings) {
            $copy = $quotation->replicate(['number', 'token', 'status', 'sent_at', 'viewed_at', 'views_count', 'responded_at', 'response_note']);
            $copy->fill([
                'number' => Quotation::nextNumber((string) $settings->get('quote_prefix', 'Q')),
                'token' => Quotation::newToken(),
                'status' => 'draft',
                'valid_until' => now()->addDays((int) $settings->get('quote_validity_days', 15)),
                'created_by' => request()->user()->id,
            ])->save();
            foreach ($quotation->items as $item) {
                $copy->items()->create($item->only(['product_id', 'description', 'pack', 'hsn', 'quantity', 'unit', 'gst_percent', 'amount', 'sort']));
            }

            return $copy;
        });

        return redirect()->route('admin.quotations.edit', $copy)->with('status', "Copied to new draft {$copy->number}.");
    }

    public function pdf(Quotation $quotation)
    {
        return response(QuotePdf::render($quotation), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.QuotePdf::filename($quotation).'"',
        ]);
    }

    /**
     * Makes (or reuses) a tracked link to the customer's quotation page and opens the share screen.
     */
    public function send(Request $request, Quotation $quotation, Settings $settings)
    {
        $channel = $request->validate(['channel' => 'required|in:whatsapp,sms,email,other'])['channel'];

        $link = TrackedLink::create([
            'code' => TrackedLink::newCode(),
            'customer_id' => $quotation->customer_id,
            'lead_id' => $quotation->lead_id,
            'created_by' => $request->user()->id,
            'target_path' => '/quote/'.$quotation->token,
            'label' => 'Quotation '.$quotation->number,
            'channel' => $channel,
            'expires_at' => $quotation->valid_until?->copy()->endOfDay()->subDays(30),
        ]);

        if ($quotation->status === 'draft') {
            $quotation->update(['status' => 'sent', 'sent_at' => now()]);
        }
        if ($quotation->lead && in_array($quotation->lead->status, ['new', 'contacted'], true)) {
            $quotation->lead->update(['status' => 'quoted', 'contacted_at' => $quotation->lead->contacted_at ?? now()]);
        }

        return redirect()->route('admin.links.show', $link)->with('status', "Quotation {$quotation->number} is ready to send — use a button below.");
    }

    public function destroy(Quotation $quotation)
    {
        abort_unless($quotation->status === 'draft', 422, 'Only drafts can be deleted.');
        $lead = $quotation->lead;
        $quotation->delete();

        return $lead ? redirect()->route('admin.leads.show', $lead)->with('status', 'Draft deleted.') : redirect()->route('admin.quotations.index');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'lead_id' => 'nullable|exists:leads,id',
            'customer_name' => 'required|string|max:150',
            'customer_company' => 'nullable|string|max:150',
            'customer_phone' => 'nullable|string|max:30',
            'customer_email' => 'nullable|email|max:190',
            'customer_gst' => ['nullable', 'string', 'max:20', 'regex:/^[0-9A-Za-z]{15}$/'],
            'customer_address' => 'nullable|string|max:500',
            'valid_until' => 'nullable|date',
            'discount' => 'nullable|numeric|min:0|max:99999999',
            'shipping' => 'nullable|numeric|min:0|max:99999999',
            'terms' => 'nullable|string|max:3000',
            'notes' => 'nullable|string|max:2000',
            'lines' => 'required|array|min:1|max:60',
            'lines.*.product_id' => 'nullable|integer|exists:products,id',
            'lines.*.description' => 'nullable|string|max:255',
            'lines.*.pack' => 'nullable|string|max:60',
            'lines.*.hsn' => 'nullable|string|max:20',
            'lines.*.quantity' => 'nullable|numeric|min:0|max:9999999',
            'lines.*.unit' => 'nullable|string|max:20',
            'lines.*.unit_price' => 'nullable|numeric|min:0|max:99999999',
            'lines.*.gst_percent' => 'nullable|numeric|min:0|max:28',
        ], ['customer_gst.regex' => 'GSTIN should be 15 letters and numbers.'], ['lines' => 'items']);

        $lines = collect($data['lines'])
            ->filter(fn ($l) => filled($l['description'] ?? null) || filled($l['product_id'] ?? null))
            ->values();

        abort_if($lines->isEmpty(), 422, 'Add at least one item.');

        return [
            'header' => [
                'lead_id' => $data['lead_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_company' => $data['customer_company'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'customer_email' => $data['customer_email'] ?? null,
                'customer_gst' => isset($data['customer_gst']) ? strtoupper($data['customer_gst']) : null,
                'customer_address' => $data['customer_address'] ?? null,
                'valid_until' => $data['valid_until'] ?? null,
                'discount' => (float) ($data['discount'] ?? 0),
                'shipping' => (float) ($data['shipping'] ?? 0),
                'terms' => $data['terms'] ?? null,
                'notes' => $data['notes'] ?? null,
            ],
            'lines' => $lines->all(),
        ];
    }

    private function syncLines(Quotation $quotation, array $lines): void
    {
        $quotation->items()->delete();
        $names = Product::whereIn('id', collect($lines)->pluck('product_id')->filter())->pluck('name', 'id');

        foreach ($lines as $i => $l) {
            $qty = (int) ($l['quantity'] ?? 1);
            $price = (float) ($l['unit_price'] ?? 0);
            $quotation->items()->create([
                'product_id' => $l['product_id'] ?? null,
                'description' => filled($l['description'] ?? null) ? $l['description'] : ($names[$l['product_id']] ?? 'Item'),
                'pack' => $l['pack'] ?? null,
                'hsn' => $l['hsn'] ?? null,
                'quantity' => $qty,
                'unit' => $l['unit'] ?? null,
                'unit_price' => $price,
                'gst_percent' => (float) ($l['gst_percent'] ?? 0),
                'amount' => round($qty * $price, 2),
                'sort' => $i,
            ]);
        }

        $quotation->unsetRelation('items');
        $quotation->recalculate();
    }
}
