<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Support\ContactIdentity;
use App\Support\CustomerSession;
use App\Support\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * Every public form (requirements 8, 14.3): one mobile-or-email field registers or signs the
 * visitor in, the submission is saved as its own lead type, and the visitor stays on the same
 * page with the thank-you message shown inside the form.
 */
class LeadController extends Controller
{
    public const PHONE_RULE = 'regex:/^\+?[0-9][0-9\s\-()]{7,19}$/';

    public const BUSINESS_TYPES = [
        'dealer' => 'Tile dealer / distributor',
        'builder' => 'Builder / developer',
        'contractor' => 'Contractor / applicator',
        'architect' => 'Architect / interior designer',
        'retailer' => 'Retail showroom',
        'institution' => 'Hotel / hospital / institution',
        'other' => 'Other business',
    ];

    /** Fields every form may send next to the single contact field. */
    public static function contactRules(): array
    {
        return [
            'contact' => 'required_without_all:phone,email|nullable|string|max:190',
            'country' => 'nullable|string|size:2',
            'phone' => 'nullable|string|max:25',
            'email' => 'nullable|string|max:190',
            'name' => 'nullable|string|max:100',
            'company' => 'nullable|string|max:150',
            'gst_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9A-Za-z]{15}$/'],
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => ['nullable', 'regex:/^[1-9][0-9]{5}$/'],
            'campaign_id' => 'nullable|integer',
        ];
    }

    /**
     * The contact (mobile or email) plus the optional details, ready for LeadService.
     * An older form may still send "phone"/"email" fields instead of "contact".
     */
    public static function person(array $data): array
    {
        $contact = $data['contact'] ?? null;
        $identity = ContactIdentity::parse($contact ?: ($data['phone'] ?? null) ?: ($data['email'] ?? null), $data['country'] ?? null, filled($contact) ? 'contact' : (filled($data['phone'] ?? null) ? 'phone' : 'email'));
        $person = collect($data)->only(['name', 'company', 'gst_number', 'city', 'state', 'pincode', 'campaign_id'])->filter()->all();

        // A second contact field (e.g. optional email next to the mobile) is kept when valid.
        if ($identity['type'] === 'phone' && filled($data['email'] ?? null) && filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $person['email'] = strtolower($data['email']);
        }

        return [...$person, 'phone' => $identity['phone'] ?? ($person['phone'] ?? null), 'email' => $identity['email'] ?? ($person['email'] ?? null), 'country_code' => $identity['country']];
    }

    /** Contact page form: general, product, bulk and dealership enquiries. */
    public function enquiry(Request $request, LeadService $leads)
    {
        $data = $request->validate(self::contactRules() + [
            'type' => ['nullable', Rule::in(['contact', 'product', 'bulk', 'dealer'])],
            'message' => 'nullable|string|max:3000',
            'product_id' => 'nullable|integer',
        ], ['gst_number.regex' => 'GSTIN should be 15 letters and numbers.', 'pincode.regex' => 'Please enter a 6-digit pincode.']);

        $product = ! empty($data['product_id']) ? Product::visible()->find($data['product_id']) : null;
        $type = ($data['type'] ?? 'contact') === 'contact' && $product ? 'product' : ($data['type'] ?? 'contact');

        $lead = $leads->capture($type, [...self::person($data), 'message' => $data['message'] ?? null], $this->items($product), $request);

        return $this->done($request, $lead, 'contact', 'Thank you! Your enquiry is received. Our team will contact you within one working day.');
    }

    /** Callback Request pop-up in the menu bar (and the home page block). */
    public function callback(Request $request, LeadService $leads)
    {
        $data = $request->validate(self::contactRules() + [
            'preferred_time' => 'nullable|string|max:60',
            'message' => 'nullable|string|max:1000',
            'product_id' => 'nullable|integer',
        ]);

        $product = ! empty($data['product_id']) ? Product::visible()->find($data['product_id']) : null;
        $lead = $leads->capture('callback', [...self::person($data), ...collect($data)->only(['preferred_time', 'message'])->all()], $this->items($product), $request);

        return $this->done($request, $lead, 'callback', 'Thank you! Our team will call you back'.(filled($data['preferred_time'] ?? null) && $data['preferred_time'] !== 'Any time' ? ' ('.$data['preferred_time'].')' : ' shortly').'.');
    }

    /** "Get offers" lead banner at the top of the page. */
    public function banner(Request $request, LeadService $leads)
    {
        $data = $request->validate(self::contactRules() + ['page' => 'nullable|string|max:190']);

        $lead = $leads->capture('banner', [...self::person($data), 'message' => 'Asked for offers from the lead banner'.(filled($data['page'] ?? null) ? ' on '.$data['page'] : '').'.'], [], $request);

        return $this->done($request, $lead, 'banner', 'Thank you! We\'ll send you our latest offers and price updates.');
    }

    /** Business Inquiry button in the menu bar. */
    public function business(Request $request, LeadService $leads)
    {
        $data = $request->validate(self::contactRules() + [
            'business_type' => ['nullable', Rule::in(array_keys(self::BUSINESS_TYPES))],
            'message' => 'nullable|string|max:3000',
        ]);

        $lead = $leads->capture('business', [
            ...self::person($data),
            'business_type' => $data['business_type'] ?? null,
            'message' => $data['message'] ?? null,
        ], [], $request);

        return $this->done($request, $lead, 'business', 'Thank you! Your business inquiry is received. Our sales team will contact you within one working day.');
    }

    /** Footer newsletter: an email address registers the subscriber as a customer. */
    public function newsletter(Request $request, LeadService $leads)
    {
        $data = $request->validateWithBag('newsletter', ['email' => 'required|string|max:190']);
        $identity = ContactIdentity::parse($data['email'], null, 'email');
        $email = $identity['email'] ?? null;

        if (! $email) {
            return $this->fail($request, 'email', 'Please enter your email address.', 'newsletter');
        }

        $already = Lead::where('type', 'newsletter')->where('email', $email)->where('status', '!=', 'spam')->exists();
        $lead = $already ? null : $leads->capture('newsletter', ['email' => $email], [], $request);
        if ($already && ($customer = Customer::where('email', $email)->first())) {
            $customer->forceFill(['unsubscribed_at' => null, 'subscribed_at' => $customer->subscribed_at ?? now()])->save();
            CustomerSession::markContactGiven();
        }

        $message = 'Thanks! You are subscribed to new designs and price updates.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'reference' => $lead?->reference]);
        }

        return back()->with('newsletter', $message);
    }

    /** Link at the bottom of every marketing email (signed, no sign-in needed). */
    public function unsubscribe(Request $request, Customer $customer)
    {
        abort_unless($request->hasValidSignature(), 403);
        $customer->forceFill(['unsubscribed_at' => now()])->save();

        return view('site.unsubscribed', ['customer' => $customer]);
    }

    public static function unsubscribeUrl(Customer $customer): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['customer' => $customer->id]);
    }

    /** Old bookmarks of the thank-you page. */
    public function thanks()
    {
        return redirect()->route('home');
    }

    private function items(?Product $product): array
    {
        return $product ? [['product_id' => $product->id, 'product_name' => $product->name, 'pack' => null, 'quantity' => 1, 'notes' => null]] : [];
    }

    /** Stay on the same page: JSON for the inline message, or back to the form without JavaScript. */
    private function done(Request $request, Lead $lead, string $form, string $message): JsonResponse|RedirectResponse
    {
        $reference = $lead->status === 'spam' ? null : $lead->reference;

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'reference' => $reference, 'account' => $lead->customer_id ? route('account.dashboard') : null]);
        }

        return back()->with('form_ok', ['form' => $form, 'message' => $message, 'reference' => $reference])->withFragment($form);
    }

    private function fail(Request $request, string $field, string $message, string $bag = 'default'): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422);
        }

        return back()->withErrors([$field => $message], $bag)->withInput();
    }
}
