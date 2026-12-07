<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\QuoteResponded;
use App\Models\Quotation;
use App\Support\QuotePdf;
use App\Support\Tracker;
use App\Support\UserAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The customer's view of a quotation: /quote/{token} (32 random characters,
 * so it can only be opened with the link we sent).
 */
class QuoteController extends Controller
{
    public function show(Request $request, string $token)
    {
        $q = Quotation::where('token', $token)->where('status', '!=', 'draft')->with('items')->firstOrFail();

        if (! UserAgent::isBot($request->userAgent()) && ! $request->user()) {
            $q->forceFill([
                'views_count' => $q->views_count + 1,
                'viewed_at' => $q->viewed_at ?? now(),
                'status' => $q->status === 'sent' ? 'viewed' : $q->status,
            ])->save();
        }

        return response()->view('quote.show', ['q' => $q])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function pdf(string $token)
    {
        $q = Quotation::where('token', $token)->where('status', '!=', 'draft')->firstOrFail();

        return response(QuotePdf::render($q), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.QuotePdf::filename($q).'"',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function respond(Request $request, Tracker $tracker, string $token)
    {
        $q = Quotation::where('token', $token)->with(['lead', 'creator'])->firstOrFail();

        if (! $q->canRespond()) {
            return redirect()->route('quote.show', $token)->with('quote_message', $q->isExpired()
                ? 'This quotation has expired — please contact us for an updated one.'
                : 'We already have your answer for this quotation. Thank you!');
        }

        $data = $request->validate([
            'answer' => 'required|in:accept,decline',
            'note' => 'nullable|string|max:500',
        ]);

        $accepted = $data['answer'] === 'accept';
        $q->update([
            'status' => $accepted ? 'accepted' : 'declined',
            'responded_at' => now(),
            'response_note' => $data['note'] ?? null,
        ]);

        if ($q->lead) {
            $q->lead->notes()->create(['body' => "Customer {$q->statusLabel()} quotation {$q->number} online".(filled($data['note'] ?? null) ? ': '.$data['note'] : '.')]);
            if ($accepted) {
                $q->lead->update(['status' => 'won']);
            }
        }

        try {
            if ($q->creator?->email) {
                Mail::to($q->creator->email)->send(new QuoteResponded($q));
            }
        } catch (Throwable $e) {
            Log::warning('Quote response alert failed', ['quote' => $q->number, 'error' => $e->getMessage()]);
        }

        return redirect()->route('quote.show', $token)->with('quote_message', $accepted
            ? 'Thank you! Our team will contact you to confirm dispatch and payment.'
            : 'Thanks for letting us know. Our team may reach out with a revised offer.');
    }
}
