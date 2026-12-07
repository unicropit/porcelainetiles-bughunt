<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\CustomerNotice;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadMessage;
use App\Models\Product;
use App\Models\Ticket;
use App\Support\ContactIdentity;
use App\Support\CustomerSession;
use App\Support\LeadService;
use App\Support\Notifier;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Customer dashboard (requirements 14.4–14.6). Sign-in is single-entry (mobile or email, no password);
 * personal data is shown only after a verified sign-in (see CustomerSession).
 */
class AccountController extends Controller
{
    private const OTP_MINUTES = 15;

    /* ---------- Sign-in ---------- */

    public function login(Request $request)
    {
        if (CustomerSession::verified($request)) {
            return redirect()->route('account.dashboard');
        }

        return view('site.account.login');
    }

    /** The Login page is the one place where a submission goes on to the dashboard (14.3). */
    public function loginSubmit(Request $request, LeadService $leads)
    {
        $data = $request->validate(['contact' => 'required|string|max:190', 'country' => 'nullable|string|size:2']);
        \App\Support\SpamGuard::verifyHuman($request);
        $identity = ContactIdentity::parse($data['contact'], $data['country'] ?? null);

        $customer = $identity['type'] === 'email'
            ? Customer::where('email', $identity['email'])->first()
            : Customer::where('phone_key', Customer::phoneKey($identity['phone']))->first();

        // New contact: first-time registration, signed in and verified on this browser.
        if (! $customer) {
            [$customer] = $leads->findOrCreateCustomer('login', ['phone' => $identity['phone'], 'email' => $identity['email'], 'country_code' => $identity['country']]);
            CustomerSession::identify($request, $customer, verified: true);
            app(\App\Support\Tracker::class)->identify($request, $customer);

            return redirect()->route('account.dashboard')->with('status', 'Welcome! Your account is ready. Add your name and company in Profile to get faster quotes.');
        }

        CustomerSession::identify($request, $customer, verified: false);
        app(\App\Support\Tracker::class)->identify($request, $customer);
        if (CustomerSession::verified($request)) {
            return redirect()->route('account.dashboard');
        }

        $this->sendCode($request, $customer);

        return redirect()->route('account.verify');
    }

    public function verify(Request $request)
    {
        $customer = CustomerSession::current($request);
        if (! $customer) {
            return redirect()->route('account.login');
        }
        if (CustomerSession::verified($request)) {
            return redirect()->route('account.dashboard');
        }

        return view('site.account.verify', [
            'customer' => $customer,
            'emailMasked' => $customer->email ? ContactIdentity::mask($customer->email) : null,
            'wa' => app(Settings::class)->whatsappUrl('Hi, please send me a sign-in link for my account (customer #'.$customer->id.').'),
        ]);
    }

    public function verifySubmit(Request $request)
    {
        $customer = CustomerSession::current($request);
        abort_unless($customer, 403);
        $request->validate(['code' => 'required|string|max:10']);

        $otp = $request->session()->get('customer_otp');
        if (! $otp || $otp['customer'] !== $customer->id || now()->timestamp > $otp['expires'] || $otp['attempts'] >= 5) {
            throw ValidationException::withMessages(['code' => 'This code has expired. Send a new one.']);
        }
        if (! Hash::check(preg_replace('/\D+/', '', $request->input('code')), $otp['hash'])) {
            $otp['attempts']++;
            $request->session()->put('customer_otp', $otp);
            throw ValidationException::withMessages(['code' => 'That code is not right. Check the latest email from us.']);
        }

        $request->session()->forget('customer_otp');
        CustomerSession::identify($request, $customer, verified: true);

        return redirect()->intended(route('account.dashboard'));
    }

    public function resend(Request $request)
    {
        $customer = CustomerSession::current($request);
        abort_unless($customer, 403);
        $this->sendCode($request, $customer);

        return back()->with('status', $customer->email ? 'We sent a new code.' : 'We could not send a code.');
    }

    /** Sign-in link the sales team sends from Admin → Customers (signed, 24 hours, single use). */
    public function magic(Request $request, Customer $customer)
    {
        abort_unless($request->hasValidSignature(), 403, 'This sign-in link has expired. Ask us for a new one.');
        abort_unless(Cache::add('magic-used:'.sha1((string) $request->query('signature')), 1, now()->addDay()), 403, 'This sign-in link was already used. Ask us for a new one.');

        CustomerSession::identify($request, $customer, verified: true);
        app(\App\Support\Tracker::class)->identify($request, $customer);

        return redirect()->route('account.dashboard');
    }

    public static function magicUrl(Customer $customer): string
    {
        return URL::temporarySignedRoute('account.magic', now()->addDay(), ['customer' => $customer->id, 'n' => Str::random(8)]);
    }

    public function logout(Request $request)
    {
        CustomerSession::logout($request);

        return redirect()->route('home')->with('status', 'You are signed out.');
    }

    /* ---------- Dashboard ---------- */

    public function dashboard(Request $request)
    {
        $customer = $this->customer($request);
        $inquiries = $this->inquiriesQuery($customer);

        return view('site.account.dashboard', [
            'customer' => $customer,
            'recent' => (clone $inquiries)->with(['items:id,lead_id,product_name,pack', 'messages'])->limit(5)->get(),
            'inquiryCount' => (clone $inquiries)->count(),
            'unread' => LeadMessage::whereIn('lead_id', (clone $inquiries)->select('id'))->where('author', 'staff')->whereNull('read_at')->count(),
            'openTickets' => $customer->tickets()->where('status', '!=', 'closed')->count(),
            'quotes' => $customer->quotations()->whereIn('status', ['sent', 'accepted'])->count(),
        ]);
    }

    public function inquiries(Request $request)
    {
        $customer = $this->customer($request);

        return view('site.account.inquiries', [
            'customer' => $customer,
            'inquiries' => $this->inquiriesQuery($customer)->with(['items:id,lead_id,product_name,pack', 'messages'])->paginate(15),
        ]);
    }

    public function inquiry(Request $request, string $reference)
    {
        $customer = $this->customer($request);
        $lead = $this->ownLead($customer, $reference);
        $lead->messages()->where('author', 'staff')->whereNull('read_at')->update(['read_at' => now()]);

        return view('site.account.inquiry', ['customer' => $customer, 'lead' => $lead->load(['items.product', 'messages.user'])]);
    }

    public function inquiryReply(Request $request, string $reference)
    {
        $customer = $this->customer($request);
        $lead = $this->ownLead($customer, $reference);
        $data = $request->validate(['body' => 'required|string|max:3000']);

        $lead->messages()->create(['customer_id' => $customer->id, 'author' => 'customer', 'body' => trim(strip_tags($data['body']))]);
        $lead->touch();

        foreach (Notifier::teamEmails($lead->assigned_to) as $email) {
            Notifier::email($email, new CustomerNotice(
                "New message on inquiry {$lead->reference}",
                $customer->displayName().' replied on inquiry '.$lead->reference,
                [Str::limit($data['body'], 1200)],
                'Open in admin',
                route('admin.leads.show', $lead),
            ), 'inquiry.customer_reply', $lead);
        }

        return redirect()->route('account.inquiry', $lead->reference)->with('status', 'Message sent. Our team will reply here and by email.');
    }

    /* ---------- Support tickets ---------- */

    public function tickets(Request $request)
    {
        $customer = $this->customer($request);

        return view('site.account.tickets', ['customer' => $customer, 'tickets' => $customer->tickets()->withCount('messages')->paginate(15)]);
    }

    public function ticketStore(Request $request)
    {
        $customer = $this->customer($request);
        $data = $request->validate([
            'subject' => 'required|string|max:190',
            'category' => ['nullable', Rule::in(array_keys(Ticket::CATEGORIES))],
            'body' => 'required|string|max:5000',
        ]);

        $ticket = Ticket::create(['reference' => 'TMP-'.Str::random(10), 'customer_id' => $customer->id, 'subject' => strip_tags($data['subject']), 'category' => $data['category'] ?? null, 'status' => 'open', 'last_reply_at' => now()]);
        $ticket->update(['reference' => 'T'.now()->format('y').str_pad((string) $ticket->id, 5, '0', STR_PAD_LEFT)]);
        $ticket->messages()->create(['customer_id' => $customer->id, 'author' => 'customer', 'body' => trim(strip_tags($data['body']))]);

        foreach (Notifier::teamEmails() as $email) {
            Notifier::email($email, new CustomerNotice("New support ticket {$ticket->reference}", $ticket->subject, [$customer->displayName().': '.Str::limit($data['body'], 1200)], 'Open in admin', route('admin.tickets.show', $ticket)), 'ticket.created', $ticket);
        }

        return redirect()->route('account.ticket', $ticket)->with('status', "Ticket {$ticket->reference} created. We'll reply here and by email.");
    }

    public function ticket(Request $request, Ticket $ticket)
    {
        $customer = $this->customer($request);
        abort_unless($ticket->customer_id === $customer->id, 404);

        return view('site.account.ticket', ['customer' => $customer, 'ticket' => $ticket->load('messages.user')]);
    }

    public function ticketReply(Request $request, Ticket $ticket)
    {
        $customer = $this->customer($request);
        abort_unless($ticket->customer_id === $customer->id, 404);
        $data = $request->validate(['body' => 'required|string|max:5000', 'close' => 'nullable|boolean']);

        $ticket->messages()->create(['customer_id' => $customer->id, 'author' => 'customer', 'body' => trim(strip_tags($data['body']))]);
        $ticket->update(['status' => $request->boolean('close') ? 'closed' : 'open', 'last_reply_at' => now()]);

        foreach (Notifier::teamEmails($ticket->assigned_to) as $email) {
            Notifier::email($email, new CustomerNotice("Customer replied on ticket {$ticket->reference}", $ticket->subject, [Str::limit($data['body'], 1200)], 'Open in admin', route('admin.tickets.show', $ticket)), 'ticket.customer_reply', $ticket);
        }

        return redirect()->route('account.ticket', $ticket)->with('status', 'Reply sent.');
    }

    /* ---------- Profile ---------- */

    public function profile(Request $request)
    {
        return view('site.account.profile', ['customer' => $this->customer($request), 'pending' => $request->session()->get('contact_change')]);
    }

    public function profileUpdate(Request $request)
    {
        $customer = $this->customer($request);
        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'company' => 'nullable|string|max:150',
            'gst_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9A-Za-z]{15}$/'],
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => ['nullable', 'regex:/^[1-9][0-9]{5}$/'],
        ], ['gst_number.regex' => 'GSTIN should be 15 letters and numbers.', 'pincode.regex' => 'Please enter a 6-digit pincode.']);

        $data = array_map(fn ($v) => is_string($v) ? trim(strip_tags($v)) : $v, $data);
        if (! empty($data['gst_number'])) {
            $data['gst_number'] = strtoupper($data['gst_number']);
        }
        $customer->update($data);

        return back()->with('status', 'Profile saved.');
    }

    /**
     * Changing the email or mobile is confirmed with a code (requirements 14.5): a new email gets the
     * code itself; a new mobile is confirmed with a code sent to the email on file. The same customer
     * record is updated — never a second one.
     */
    public function contactChange(Request $request)
    {
        $customer = $this->customer($request);
        $data = $request->validate(['contact' => 'required|string|max:190', 'country' => 'nullable|string|size:2']);
        $identity = ContactIdentity::parse($data['contact'], $data['country'] ?? null);

        $taken = $identity['type'] === 'email'
            ? Customer::where('email', $identity['email'])->whereKeyNot($customer->id)->exists()
            : Customer::where('phone_key', Customer::phoneKey($identity['phone']))->whereKeyNot($customer->id)->exists();
        if ($taken) {
            throw ValidationException::withMessages(['contact' => 'This '.($identity['type'] === 'email' ? 'email' : 'mobile number').' belongs to another account. Contact us and we\'ll merge them.']);
        }

        $sendTo = $identity['type'] === 'email' ? $identity['email'] : $customer->email;
        if (! $sendTo) {
            throw ValidationException::withMessages(['contact' => 'Add an email address first, so we can confirm the change with a code.']);
        }

        $code = (string) random_int(100000, 999999);
        $request->session()->put('contact_change', ['type' => $identity['type'], 'value' => $identity['type'] === 'email' ? $identity['email'] : $identity['phone'], 'country' => $identity['country'], 'hash' => Hash::make($code), 'expires' => now()->addMinutes(self::OTP_MINUTES)->timestamp, 'attempts' => 0, 'sent_to' => ContactIdentity::mask($sendTo)]);
        Notifier::email($sendTo, new CustomerNotice('Your confirmation code: '.$code, 'Confirm your new '.($identity['type'] === 'email' ? 'email address' : 'mobile number'), ["Your code is {$code}. It is valid for ".self::OTP_MINUTES.' minutes.', 'If you did not ask for this change, ignore this email and your account stays as it is.']), 'account.contact_change', $customer);

        return back()->with('status', 'We sent a 6-digit code to '.ContactIdentity::mask($sendTo).'.');
    }

    public function contactConfirm(Request $request)
    {
        $customer = $this->customer($request);
        $request->validate(['code' => 'required|string|max:10']);
        $pending = $request->session()->get('contact_change');

        if (! $pending || now()->timestamp > $pending['expires'] || $pending['attempts'] >= 5) {
            $request->session()->forget('contact_change');
            throw ValidationException::withMessages(['code' => 'This code has expired. Start the change again.']);
        }
        if (! Hash::check(preg_replace('/\D+/', '', $request->input('code')), $pending['hash'])) {
            $pending['attempts']++;
            $request->session()->put('contact_change', $pending);
            throw ValidationException::withMessages(['code' => 'That code is not right.']);
        }

        $pending['type'] === 'email'
            ? $customer->update(['email' => $pending['value']])
            : $customer->forceFill(['phone' => $pending['value'], 'phone_key' => Customer::phoneKey($pending['value']), 'country_code' => $pending['country']])->save();
        $request->session()->forget('contact_change');

        return back()->with('status', ucfirst($pending['type'] === 'email' ? 'email' : 'mobile number').' updated.');
    }

    /* ---------- Tile requirement calculator, quotations, products, contact ---------- */

    public function calculator(Request $request)
    {
        return view('site.account.calculator', [
            'customer' => $this->customer($request),
            'products' => Product::visible()->with('variants:id,product_id,label')->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /** Sends the calculator result as an inquiry, so the team quotes the exact quantity. */
    public function calculatorInquiry(Request $request, LeadService $leads)
    {
        $customer = $this->customer($request);
        $sizes = array_keys(config('tiles.boxes'));
        $data = $request->validate([
            'product_id' => 'nullable|integer',
            'size' => ['required', Rule::in($sizes)],
            'area_sqm' => 'required|numeric|min:0.5|max:1000000',
            'wastage' => 'required|numeric|min:0|max:30',
            'boxes' => 'required|integer|min:1|max:10000000',
            'message' => 'nullable|string|max:1000',
        ]);
        $product = ! empty($data['product_id']) ? Product::visible()->find($data['product_id']) : null;
        $summary = sprintf('Requirement calculator: %s sq m + %s%% wastage in %s = %d boxes.', rtrim(rtrim(number_format((float) $data['area_sqm'], 2, '.', ''), '0'), '.'), $data['wastage'], $data['size'], $data['boxes']);

        $lead = $leads->capture('product', [
            ...$customer->only(['name', 'company', 'phone', 'email', 'city', 'state']),
            'message' => trim($summary.' '.($data['message'] ?? '')),
            'details' => ['calculator' => collect($data)->except('message')->all()],
        ], [[
            'product_id' => $product?->id,
            'product_name' => $product?->name ?? 'Tiles '.$data['size'],
            'pack' => $data['size'],
            'quantity' => (int) $data['boxes'],
            'notes' => 'Boxes (from the requirement calculator)',
        ]], $request, trusted: true);

        return redirect()->route('account.inquiry', $lead->reference)->with('status', "Sent as inquiry {$lead->reference}. Our team will quote for {$data['boxes']} boxes.");
    }

    public function quotations(Request $request)
    {
        $customer = $this->customer($request);

        return view('site.account.quotations', ['customer' => $customer, 'quotes' => $customer->quotations()->whereIn('status', ['sent', 'accepted', 'declined', 'expired'])->paginate(15)]);
    }

    public function products(Request $request)
    {
        $customer = $this->customer($request);
        $term = trim((string) $request->query('q'));

        return view('site.account.products', [
            'customer' => $customer,
            'term' => $term,
            'products' => Product::visible()->search($term)->with(['category:id,name,slug', 'variants:id,product_id,label'])->orderByDesc('is_featured')->orderBy('sort')->paginate(12)->withQueryString(),
        ]);
    }

    public function contact(Request $request)
    {
        return view('site.account.contact', ['customer' => $this->customer($request)]);
    }

    /* ---------- Helpers ---------- */

    private function customer(Request $request): Customer
    {
        return CustomerSession::current($request);
    }

    private function inquiriesQuery(Customer $customer)
    {
        return Lead::where('customer_id', $customer->id)->whereNotIn('type', ['newsletter'])->where('status', '!=', 'spam')->latest();
    }

    /** Customers only ever see their own inquiries (requirements 19.3). */
    private function ownLead(Customer $customer, string $reference): Lead
    {
        return $this->inquiriesQuery($customer)->where('reference', $reference)->firstOrFail();
    }

    private function sendCode(Request $request, Customer $customer): void
    {
        if (! $customer->email) {
            $request->session()->forget('customer_otp');

            return;
        }

        $code = (string) random_int(100000, 999999);
        $request->session()->put('customer_otp', ['customer' => $customer->id, 'hash' => Hash::make($code), 'expires' => now()->addMinutes(self::OTP_MINUTES)->timestamp, 'attempts' => 0]);
        Notifier::email($customer->email, new CustomerNotice(
            'Your sign-in code: '.$code,
            'Your sign-in code',
            ["Use {$code} to open your account on ".app(Settings::class)->get('site_name').'. It is valid for '.self::OTP_MINUTES.' minutes.', 'If you did not try to sign in, you can ignore this email.'],
        ), 'account.sign_in_code', $customer);
    }
}
