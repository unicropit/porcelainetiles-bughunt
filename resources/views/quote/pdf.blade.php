@php use App\Support\Money; @endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 32px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #222222; }
    h1 { font-size: 20px; margin: 0; color: #282828; }
    .muted { color: #646464; }
    .head td { vertical-align: top; }
    .box { border: 1px solid #cecece; border-radius: 6px; padding: 8px 10px; }
    table { width: 100%; border-collapse: collapse; }
    .items th { background: #282828; color: #fff; font-weight: bold; padding: 6px; text-align: left; font-size: 9.5px; }
    .items td { padding: 6px; border-bottom: 1px solid #dddddd; }
    .num { text-align: right; white-space: nowrap; }
    .totals td { padding: 4px 6px; }
    .grand td { font-size: 13px; font-weight: bold; border-top: 2px solid #282828; padding-top: 7px; }
    .small { font-size: 9px; }
    .pill { display: inline-block; padding: 2px 8px; border-radius: 10px; background: #eaeaea; color: #282828; font-weight: bold; font-size: 9px; }
</style>
</head>
<body>
<table class="head">
    <tr>
        <td style="width:60%">
            @if ($logo)<img src="{{ $logo }}" style="max-height:48px; max-width:200px"><br>@endif
            <strong style="font-size:14px">{{ $settings->get('site_name') }}</strong><br>
            <span class="muted">{!! nl2br(e($settings->get('address'))) !!}</span><br>
            @if ($settings->get('phone_primary'))<span class="muted">Phone: {{ $settings->get('phone_primary') }}</span><br>@endif
            @if ($settings->get('email_sales'))<span class="muted">Email: {{ $settings->get('email_sales') }}</span><br>@endif
            @if ($settings->get('gst_number'))<span class="muted">GSTIN: {{ $settings->get('gst_number') }}</span>@endif
        </td>
        <td style="width:40%; text-align:right">
            <h1>QUOTATION</h1>
            <strong>{{ $q->number }}</strong><br>
            <span class="muted">Date: {{ ($q->sent_at ?? $q->created_at)->format('d M Y') }}</span><br>
            @if ($q->valid_until)<span class="muted">Valid until: {{ $q->valid_until->format('d M Y') }}</span><br>@endif
            @if ($q->lead)<span class="muted">Enquiry ref: {{ $q->lead->reference }}</span>@endif
        </td>
    </tr>
</table>

<div class="box" style="margin:14px 0">
    <span class="muted small">QUOTATION FOR</span><br>
    <strong>{{ $q->customer_name }}</strong>@if ($q->customer_company) — {{ $q->customer_company }}@endif<br>
    @if ($q->customer_address){{ $q->customer_address }}<br>@endif
    {{ collect([$q->customer_phone, $q->customer_email])->filter()->implode(' · ') }}
    @if ($q->customer_gst)<br>GSTIN: {{ $q->customer_gst }}@endif
</div>

<table class="items">
    <thead><tr><th style="width:4%">#</th><th>Item</th><th style="width:9%">HSN</th><th class="num" style="width:10%">Qty</th><th class="num" style="width:13%">Rate</th><th class="num" style="width:8%">GST</th><th class="num" style="width:15%">Amount</th></tr></thead>
    <tbody>
        @foreach ($q->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $item->description }}</strong>@if ($item->pack)<br><span class="muted">Pack: {{ $item->pack }}</span>@endif</td>
                <td>{{ $item->hsn }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} {{ $item->unit }}</td>
                <td class="num">{{ Money::inr($item->unit_price) }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($item->gst_percent, 2), '0'), '.') }}%</td>
                <td class="num">{{ Money::inr($item->amount) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table style="margin-top:10px">
    <tr>
        <td style="width:55%; vertical-align:top; padding-right:16px">
            @if ($q->notes)<p><strong>Notes</strong><br>{!! nl2br(e($q->notes)) !!}</p>@endif
            @if ($settings->get('bank_details'))<p><strong>Bank details</strong><br>{!! nl2br(e($settings->get('bank_details'))) !!}</p>@endif
        </td>
        <td style="width:45%; vertical-align:top">
            <table class="totals">
                <tr><td>Subtotal</td><td class="num">{{ Money::inr($q->subtotal) }}</td></tr>
                @if ($q->discount > 0)<tr><td>Discount</td><td class="num">− {{ Money::inr($q->discount) }}</td></tr>@endif
                @foreach ($q->taxBreakdown() as $rate => $amount)<tr><td>GST @ {{ $rate }}%</td><td class="num">{{ Money::inr($amount) }}</td></tr>@endforeach
                @if ($q->shipping > 0)<tr><td>Freight / shipping</td><td class="num">{{ Money::inr($q->shipping) }}</td></tr>@endif
                <tr class="grand"><td>Total</td><td class="num">{{ Money::inr($q->total) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

@if ($q->terms)
    <p style="margin-top:14px"><strong>Terms &amp; conditions</strong><br><span class="small">{!! nl2br(e($q->terms)) !!}</span></p>
@endif
<p class="small muted" style="margin-top:18px">View and accept online: {{ $q->publicUrl() }}</p>
</body>
</html>
