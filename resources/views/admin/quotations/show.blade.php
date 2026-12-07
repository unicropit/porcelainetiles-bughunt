@extends('layouts.admin')

@php use App\Support\Money; @endphp

@section('title', 'Quotation '.$quotation->number)

@section('content')
    @php($canWork = in_array(auth()->user()->role, ['admin', 'sales'], true))
    <p class="back"><a href="{{ $quotation->lead ? route('admin.leads.show', $quotation->lead) : route('admin.quotations.index') }}">← {{ $quotation->lead ? 'Lead '.$quotation->lead->reference : 'All quotations' }}</a></p>

    <div class="lead-head card">
        <div>
            <div class="lead-head__tags">
                <span class="pill pill--q-{{ $quotation->status }}">{{ $quotation->statusLabel() }}</span>
                @if ($quotation->valid_until)<span class="muted">valid until {{ $quotation->valid_until->format('d M Y') }}@if ($quotation->isExpired()) (expired)@endif</span>@endif
                @if ($quotation->views_count)<span class="muted">· opened {{ $quotation->views_count }}× by the customer, first {{ $quotation->viewed_at->diffForHumans() }}</span>@endif
            </div>
            <h2 class="lead-head__name">{{ $quotation->number }} · {{ $quotation->customer_name }} <span class="muted">· {{ Money::inr($quotation->total) }}</span></h2>
            @if ($quotation->response_note)<p class="muted">Customer note: “{{ $quotation->response_note }}”</p>@endif
        </div>
        <div class="lead-head__actions">
            <a href="{{ route('admin.quotations.pdf', $quotation) }}" target="_blank" rel="noopener" class="btn btn--outline"><x-icon name="file" :size="16" /> PDF</a>
            @if ($canWork)
                @unless (in_array($quotation->status, ['accepted', 'declined'], true))
                    <a href="{{ route('admin.quotations.edit', $quotation) }}" class="btn btn--outline"><x-icon name="edit" :size="16" /> Edit</a>
                @endunless
                <form method="post" action="{{ route('admin.quotations.duplicate', $quotation) }}">@csrf<button class="btn btn--ghost" type="submit">Duplicate</button></form>
            @endif
        </div>
    </div>

    <div class="lead-grid">
        <div class="lead-grid__main">
            <section class="card card--flush">
                <table class="table">
                    <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">GST</th><th class="num">Amount</th></tr></thead>
                    <tbody>
                        @foreach ($quotation->items as $item)
                            <tr>
                                <td data-label="Item"><strong>{{ $item->description }}</strong>@if ($item->pack)<small class="muted block">{{ $item->pack }}@if ($item->hsn) · HSN {{ $item->hsn }}@endif</small>@endif</td>
                                <td class="num" data-label="Qty">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} {{ $item->unit }}</td>
                                <td class="num" data-label="Rate">{{ Money::inr($item->unit_price) }}</td>
                                <td class="num" data-label="GST">{{ rtrim(rtrim(number_format($item->gst_percent, 2), '0'), '.') }}%</td>
                                <td class="num" data-label="Amount">{{ Money::inr($item->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <dl class="qsum__totals qsum__totals--card">
                    <dt>Subtotal</dt><dd>{{ Money::inr($quotation->subtotal) }}</dd>
                    @if ($quotation->discount > 0)<dt>Discount</dt><dd>− {{ Money::inr($quotation->discount) }}</dd>@endif
                    @foreach ($quotation->taxBreakdown() as $rate => $amount)<dt>GST @ {{ $rate }}%</dt><dd>{{ Money::inr($amount) }}</dd>@endforeach
                    @if ($quotation->shipping > 0)<dt>Freight</dt><dd>{{ Money::inr($quotation->shipping) }}</dd>@endif
                    <dt class="qsum__grand">Total</dt><dd class="qsum__grand">{{ Money::inr($quotation->total) }}</dd>
                </dl>
            </section>
        </div>
        <aside class="lead-grid__side">
            @if ($canWork && ! in_array($quotation->status, ['accepted', 'declined'], true))
                <form method="post" action="{{ route('admin.quotations.send', $quotation) }}" class="card form">
                    @csrf
                    <h3 class="card__title">Send to the customer</h3>
                    <p class="field__hint">Creates a tracked link to the online quotation, where they can download the PDF and accept it. You'll see when they open it.</p>
                    <div class="field">
                        <label for="q-channel">Send by</label>
                        <select id="q-channel" name="channel">@foreach (\App\Models\TrackedLink::CHANNELS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                    </div>
                    <button class="btn btn--primary btn--block" type="submit"><x-icon name="link" :size="16" /> {{ $quotation->status === 'draft' ? 'Send quotation' : 'Send again' }}</button>
                    @if ($link)<a href="{{ route('admin.links.show', $link) }}" class="link">Last link: {{ $link->channelLabel() }} · {{ $link->opens_count ? 'opened '.$link->opens_count.'×' : 'not opened yet' }}</a>@endif
                </form>
            @endif
            <section class="card">
                <h3 class="card__title">Details</h3>
                <dl class="facts">
                    <dt>Customer</dt><dd>{{ $quotation->customer_name }}@if ($quotation->customer_company)<br>{{ $quotation->customer_company }}@endif</dd>
                    @if ($quotation->customer_phone)<dt>Phone</dt><dd>{{ $quotation->customer_phone }}</dd>@endif
                    @if ($quotation->customer_gst)<dt>GSTIN</dt><dd>{{ $quotation->customer_gst }}</dd>@endif
                    <dt>Made by</dt><dd>{{ $quotation->creator?->name }} · {{ $quotation->created_at->format('d M Y') }}</dd>
                    @if ($quotation->sent_at)<dt>Sent</dt><dd>{{ $quotation->sent_at->diffForHumans() }}</dd>@endif
                    @if ($quotation->status !== 'draft')<dt>Customer link</dt><dd><a href="{{ $quotation->publicUrl() }}" target="_blank" rel="noopener" class="link break">Open as customer</a></dd>@endif
                </dl>
            </section>
            @if ($canWork && $quotation->status === 'draft')
                <form method="post" action="{{ route('admin.quotations.destroy', $quotation) }}" data-confirm="Delete draft {{ $quotation->number }}?" class="danger-zone">
                    @csrf @method('delete')
                    <button class="btn btn--danger btn--sm" type="submit">Delete draft</button>
                </form>
            @endif
        </aside>
    </div>
@endsection
