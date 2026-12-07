@extends('layouts.site')

@php use App\Support\Money; @endphp

@section('title', 'Quotation '.$q->number.' — '.$settings->get('site_name'))

@push('head')<meta name="robots" content="noindex, nofollow">@endpush

@section('content')
    @php($wa = $settings->whatsappUrl('Hello, I have a question about quotation '.$q->number.'.'))
    <section class="section section--tight">
        <div class="wrap quote">
            @if (session('quote_message'))<div class="flash">{{ session('quote_message') }}</div>@endif

            <div class="quote__head">
                <div>
                    <span class="kicker">Quotation</span>
                    <h1 class="quote__title">{{ $q->number }}</h1>
                    <p class="muted">For <strong>{{ $q->customer_name }}</strong>@if ($q->customer_company), {{ $q->customer_company }}@endif · {{ ($q->sent_at ?? $q->created_at)->format('d M Y') }}</p>
                </div>
                <div class="quote__status">
                    @if ($q->status === 'accepted')
                        <span class="qbadge qbadge--ok">✓ Accepted {{ $q->responded_at?->format('d M Y') }}</span>
                    @elseif ($q->status === 'declined')
                        <span class="qbadge">Declined</span>
                    @elseif ($q->isExpired())
                        <span class="qbadge qbadge--warn">Expired {{ $q->valid_until->format('d M Y') }}</span>
                    @elseif ($q->valid_until)
                        <span class="qbadge">Valid until {{ $q->valid_until->format('d M Y') }}</span>
                    @endif
                </div>
            </div>

            <div class="quote__card">
                <div class="table-wrap">
                    <table class="qtable">
                        <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">GST</th><th class="num">Amount</th></tr></thead>
                        <tbody>
                            @foreach ($q->items as $item)
                                <tr>
                                    <td data-label="Item"><strong>{{ $item->description }}</strong>@if ($item->pack)<small>Pack: {{ $item->pack }}</small>@endif</td>
                                    <td class="num" data-label="Qty">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} {{ $item->unit }}</td>
                                    <td class="num" data-label="Rate">{{ Money::inr($item->unit_price) }}</td>
                                    <td class="num" data-label="GST">{{ rtrim(rtrim(number_format($item->gst_percent, 2), '0'), '.') }}%</td>
                                    <td class="num" data-label="Amount">{{ Money::inr($item->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="qtotals">
                    <dt>Subtotal</dt><dd>{{ Money::inr($q->subtotal) }}</dd>
                    @if ($q->discount > 0)<dt>Discount</dt><dd>− {{ Money::inr($q->discount) }}</dd>@endif
                    @foreach ($q->taxBreakdown() as $rate => $amount)<dt>GST @ {{ $rate }}%</dt><dd>{{ Money::inr($amount) }}</dd>@endforeach
                    @if ($q->shipping > 0)<dt>Freight / shipping</dt><dd>{{ Money::inr($q->shipping) }}</dd>@endif
                    <dt class="qtotals__grand">Total</dt><dd class="qtotals__grand">{{ Money::inr($q->total) }}</dd>
                </dl>
            </div>

            <div class="quote__actions">
                @if ($q->canRespond())
                    <form method="post" action="{{ route('quote.respond', $q->token) }}" class="quote__accept">
                        @csrf
                        <input type="hidden" name="answer" value="accept">
                        <label class="sr-only" for="q-note">Note (optional)</label>
                        <input id="q-note" name="note" maxlength="500" placeholder="Add a note (delivery date, place…) — optional">
                        <button class="btn btn--primary btn--lg" type="submit">✓ Accept quotation</button>
                    </form>
                @endif
                <div class="quote__more">
                    <a href="{{ route('quote.pdf', $q->token) }}" class="btn btn--outline"><x-icon name="file" :size="18" /> Download PDF</a>
                    @if ($wa)<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" :size="18" /> Ask a question</a>@endif
                    @if ($q->canRespond())
                        <form method="post" action="{{ route('quote.respond', $q->token) }}" data-confirm="Decline this quotation?">
                            @csrf
                            <input type="hidden" name="answer" value="decline">
                            <button class="btn btn--ghost-dark" type="submit">Decline</button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($q->notes)<div class="prose prose--flat quote__notes"><h3>Notes</h3><p>{!! nl2br(e($q->notes)) !!}</p></div>@endif
            @if ($q->terms)<div class="prose prose--flat quote__notes"><h3>Terms &amp; conditions</h3><p>{!! nl2br(e($q->terms)) !!}</p></div>@endif
        </div>
    </section>
    <script>
        document.querySelectorAll('[data-confirm]').forEach(function (f) {
            f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
        });
    </script>
@endsection
