<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Support\ContactIdentity;
use App\Support\CustomerSession;
use App\Support\LeadScore;
use App\Support\LeadService;
use App\Support\Tracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Multi-step B2B inquiry pop-up (requirements 12), opened by every Inquiry button (product cards,
 * product pages, blogs, city pages):
 *   1. Contact — mobile or email. The customer and the inquiry are saved right here, so the lead is
 *      never lost even if the pop-up is closed. Known visitors skip this step.
 *   2. Requirement — quantity and size, when it's needed (optional, Skip)
 *   3. Product details — finish / customisation and a message (optional, Skip)
 *   4. Extra — company, business type, delivery city (optional, Skip)
 * Every answer is added to the same inquiry as soon as it's sent.
 */
class InquiryController extends Controller
{
    public const WHEN = ['Immediately', 'Within 2 weeks', 'Within 1 month', '1–3 months', 'More than 3 months', 'Just checking prices'];

    public const UNITS = ['sq m' => 'sq m', 'sq ft' => 'sq ft', 'boxes' => 'boxes'];

    /** Opens the pop-up: known visitors get their inquiry saved at once and start at Step 2. */
    public function start(Request $request, LeadService $leads): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'size' => 'nullable|string|max:60',
            'context' => 'nullable|string|max:150',
        ]);
        [$product, $category] = $this->subject($data);
        $customer = $this->knownCustomer($request);
        rescue(fn () => app(Tracker::class)->record($request, 'inquiry_open', ['product_id' => $product?->id, 'category_id' => $category?->id]), report: false);

        $payload = ['product' => $product?->name ?? $category?->name ?? 'your requirement', 'sizes' => $product ? $product->variants->pluck('label')->values() : [], 'when' => self::WHEN];

        if (! $customer) {
            return response()->json(['step' => 1] + $payload);
        }

        $lead = $this->recentLead($customer, $product, $category) ?? $leads->capture('product', [
            ...$customer->only(['name', 'company', 'phone', 'email', 'gst_number', 'city', 'state', 'pincode']),
            'message' => $this->contextMessage($data),
        ], [$this->item($product, $category, $data['size'] ?? null)], $request, trusted: true);

        return response()->json(['step' => 2, 'reference' => $lead->reference, 'token' => $this->token($lead), 'known' => true] + $payload);
    }

    /** Step 1: mobile or email → customer + inquiry saved (spam checks apply). */
    public function contact(Request $request, LeadService $leads): JsonResponse
    {
        $data = $request->validate([
            'contact' => 'required|string|max:190',
            'country' => 'nullable|string|size:2',
            'product_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'size' => 'nullable|string|max:60',
            'context' => 'nullable|string|max:150',
        ]);
        [$product, $category] = $this->subject($data);
        $identity = ContactIdentity::parse($data['contact'], $data['country'] ?? null);

        $lead = $leads->capture('product', [
            'phone' => $identity['phone'],
            'email' => $identity['email'],
            'country_code' => $identity['country'],
            'message' => $this->contextMessage($data),
            'details' => ['answers' => [], 'source' => $data['context'] ?? null],
        ], [$this->item($product, $category, $data['size'] ?? null)], $request);

        return response()->json([
            'step' => 2,
            'reference' => $lead->status === 'spam' ? null : $lead->reference,
            'token' => $this->token($lead),
            'product' => $product?->name ?? $category?->name ?? 'your requirement',
            'sizes' => $product ? $product->variants->pluck('label')->values() : [],
            'when' => self::WHEN,
        ]);
    }

    /** Steps 2–4: each answer is added to the same inquiry straight away. */
    public function step(Request $request, string $reference): JsonResponse
    {
        $lead = Lead::where('reference', $reference)->with(['items', 'customer'])->firstOrFail();
        abort_unless(hash_equals($this->token($lead), (string) $request->input('token')), 403);

        $step = (int) $request->input('step');
        abort_unless(in_array($step, [2, 3, 4], true), 422);

        $data = $request->validate(match ($step) {
            2 => ['quantity' => 'nullable|numeric|min:0|max:100000000', 'unit' => ['nullable', Rule::in(array_keys(self::UNITS))], 'size' => 'nullable|string|max:60', 'when' => ['nullable', Rule::in(self::WHEN)]],
            3 => ['finish' => 'nullable|string|max:150', 'customisation' => 'nullable|string|max:500', 'message' => 'nullable|string|max:3000'],
            4 => ['name' => 'nullable|string|max:100', 'company' => 'nullable|string|max:150', 'business_type' => ['nullable', Rule::in(array_keys(LeadController::BUSINESS_TYPES))], 'city' => 'nullable|string|max:100'],
        });
        $data = array_filter(array_map(fn ($v) => is_string($v) ? trim(strip_tags($v)) : $v, $data), fn ($v) => $v !== null && $v !== '');

        $details = (array) $lead->details;
        $answers = (array) ($details['answers'] ?? []);
        $item = $lead->items->first();

        if ($step === 2) {
            if (isset($data['quantity'])) {
                $qty = rtrim(rtrim(number_format((float) $data['quantity'], 2, '.', ''), '0'), '.');
                $answers['Quantity'] = $qty.' '.($data['unit'] ?? 'sq m');
                if ($item) {
                    $item->quantity = max(1, (int) round((float) $data['quantity']));
                    $item->notes = Str::limit('Required: '.$answers['Quantity'], 250, '');
                }
            }
            if (! empty($data['size'])) {
                $answers['Size'] = $data['size'];
                if ($item) {
                    $item->pack = Str::limit($data['size'], 60, '');
                }
            }
            if (! empty($data['when'])) {
                $answers['Needed'] = $data['when'];
            }
            $item?->save();
        }

        if ($step === 3) {
            foreach (['finish' => 'Finish / look', 'customisation' => 'Changes / customisation'] as $key => $label) {
                if (! empty($data[$key])) {
                    $answers[$label] = $data[$key];
                }
            }
            if (! empty($data['message'])) {
                $lead->message = trim(($lead->message ? $lead->message."\n\n" : '').$data['message']);
            }
        }

        if ($step === 4) {
            foreach (['name', 'company', 'business_type', 'city'] as $field) {
                if (! empty($data[$field])) {
                    $lead->{$field} = $data[$field];
                    if ($lead->customer && blank($lead->customer->{$field}) && $field !== 'business_type') {
                        $lead->customer->{$field} = $data[$field];
                    }
                }
            }
            if (! empty($data['business_type'])) {
                $answers['Business'] = LeadController::BUSINESS_TYPES[$data['business_type']];
            }
            if (! empty($data['city'])) {
                $answers['Delivery city'] = $data['city'];
            }
            $lead->customer?->save();
        }

        $details['answers'] = $answers;
        $lead->details = $details;
        if ($data) {
            $lead->steps_completed = max((int) $lead->steps_completed, $step);
        }
        $lead->save();

        // Completing Steps 2–3 is a strong buying signal (requirements 16.3).
        if ($data && $lead->customer && $step <= 3) {
            app(Tracker::class)->record($request, 'inquiry_step', ['lead_id' => $lead->id, 'value' => 'step'.$step, 'product_id' => $item?->product_id]);
            LeadScore::refresh($lead->customer);
        }

        return response()->json(['step' => $step < 4 ? $step + 1 : 'done', 'reference' => $lead->status === 'spam' ? null : $lead->reference]);
    }

    /** @return array{0: ?Product, 1: ?Category} */
    private function subject(array $data): array
    {
        $product = ! empty($data['product_id']) ? Product::visible()->with('variants:id,product_id,label')->find($data['product_id']) : null;
        $category = ! $product && ! empty($data['category_id']) ? Category::active()->find($data['category_id']) : null;

        return [$product, $category];
    }

    private function item(?Product $product, ?Category $category, ?string $size): array
    {
        $size = $product && $size && $product->variants->pluck('label')->contains($size) ? $size : null;

        return [
            'product_id' => $product?->id,
            'product_name' => $product?->name ?? ($category ? $category->name : 'Tiles (general requirement)'),
            'pack' => $size,
            'quantity' => 1,
            'notes' => null,
        ];
    }

    private function contextMessage(array $data): string
    {
        return 'Inquiry from the website'.(filled($data['context'] ?? null) ? ' ('.Str::limit(strip_tags($data['context']), 140, '').')' : '').'.';
    }

    /** Same product within the hour: continue that inquiry instead of creating another. */
    private function recentLead(Customer $customer, ?Product $product, ?Category $category): ?Lead
    {
        return Lead::where('customer_id', $customer->id)->where('status', 'new')->where('created_at', '>=', now()->subHour())
            ->whereHas('items', fn ($q) => $product ? $q->where('product_id', $product->id) : $q->whereNull('product_id')->where('product_name', $category?->name ?? 'Tiles (general requirement)'))
            ->latest('id')->first();
    }

    /** The customer this browser belongs to (a form submitted earlier, a sign-in, or an opened personal link). */
    private function knownCustomer(Request $request): ?Customer
    {
        $customer = CustomerSession::current($request)
            ?? (($id = rescue(fn () => app(Tracker::class)->visitor($request, create: false)?->customer_id, null, report: false)) ? Customer::find($id) : null);

        return $customer && ($customer->phone || $customer->email) ? $customer : null;
    }

    private function token(Lead $lead): string
    {
        return hash_hmac('sha256', 'inquiry|'.$lead->id.'|'.$lead->reference, (string) config('app.key'));
    }
}
