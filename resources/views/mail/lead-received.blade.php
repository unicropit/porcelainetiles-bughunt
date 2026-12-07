<!doctype html>
<html><body style="font-family:Arial,sans-serif;color:#222222;line-height:1.6">
<p>Hello{{ $lead->name ? " ".$lead->name : "" }},</p>
<p>Thank you for contacting {{ $settings->get('site_name') }}. We have received your {{ strtolower($lead->typeLabel()) }} (reference <strong>{{ $lead->reference }}</strong>) and our team will get back to you shortly.</p>
@if ($lead->items->isNotEmpty())
    <p>Products you asked about:</p>
    <ul>@foreach ($lead->items as $item)<li>{{ $item->product_name }}@if ($item->pack) — {{ $item->pack }}@endif × {{ $item->quantity }}</li>@endforeach</ul>
@endif
@if ($settings->get('phone_primary'))<p>Need us sooner? Call {{ $settings->get('phone_primary') }}.</p>@endif
<p>Regards,<br>{{ $settings->get('site_name') }}</p>
</body></html>
