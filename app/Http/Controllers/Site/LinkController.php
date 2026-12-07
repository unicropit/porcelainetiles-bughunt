<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\LinkOpenedAlert;
use App\Models\LinkOpen;
use App\Models\TrackedLink;
use App\Support\Settings;
use App\Support\Tracker;
use App\Support\UserAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * /l/{code}: personal links sent by WhatsApp, SMS or email. Opening one
 * ties this browser to the customer (even on a new device), logs the open
 * on their journey and alerts the team member who sent it.
 */
class LinkController extends Controller
{
    public function open(Request $request, Tracker $tracker, Settings $settings, string $code)
    {
        $link = TrackedLink::where('code', $code)->first();

        if (! $link) {
            return redirect()->route('home');
        }

        $target = url($link->target_path);

        // Link previews (WhatsApp, Facebook…) and crawlers don't count as opens.
        if (UserAgent::isBot($request->userAgent())) {
            return redirect($target);
        }

        $expired = $link->isExpired();
        $visitor = null;
        $newDevice = false;

        try {
            if ($tracker->shouldTrack($request)) {
                if (! $expired) {
                    // The visit that starts here is attributed to this link.
                    $request->query->add(['utm_source' => $link->channel, 'utm_medium' => 'tracked_link', 'utm_campaign' => $link->code]);
                }

                $visitor = $tracker->visitor($request);
                $newDevice = $visitor->wasRecentlyCreated || ($link->customer_id && $visitor->customer_id !== $link->customer_id);

                // A forwarded link never moves a browser that already belongs to someone else.
                if (! $expired && $link->customer_id && ! $visitor->customer_id) {
                    $visitor->forceFill(['customer_id' => $link->customer_id, 'anonymized_at' => null])->save();
                    $tracker->queueCookie($visitor);
                }

                $tracker->record($request, 'link_open', [
                    'tracked_link_id' => $link->id,
                    'product_id' => $link->product_id,
                    'value' => $link->channel.($expired ? ' (expired)' : ''),
                ]);
            }

            // This visit (even without tracking cookies) belongs to the customer, so an enquiry is one click.
            // A browser that already belongs to someone else keeps its own customer.
            if (! $expired && $link->customer_id && (! $visitor || ! $visitor->customer_id || $visitor->customer_id === $link->customer_id)
                && ! $request->session()->has('customer_id')) {
                $request->session()->put('customer_id', $link->customer_id);
            }

            LinkOpen::create([
                'tracked_link_id' => $link->id,
                'visitor_id' => $visitor?->id,
                'new_device' => $newDevice,
                'expired' => $expired,
                'opened_at' => now(),
                ...UserAgent::parse($request->userAgent()),
            ]);

            $first = $link->first_opened_at === null;
            $link->forceFill([
                'opens_count' => $link->opens_count + 1,
                'first_opened_at' => $link->first_opened_at ?? now(),
                'last_opened_at' => now(),
            ])->save();

            if ($first && ! $expired && $settings->get('link_alert_email') && $link->creator?->email) {
                Mail::to($link->creator->email)->send(new LinkOpenedAlert($link));
            }
        } catch (Throwable $e) {
            // Never block the customer from reaching the page.
            Log::warning('Tracked link open failed', ['code' => $code, 'error' => $e->getMessage()]);
        }

        return redirect($target);
    }
}
