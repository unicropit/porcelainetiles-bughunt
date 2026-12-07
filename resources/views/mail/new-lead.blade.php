<!doctype html>
<html><body style="font-family:Arial,sans-serif;color:#222222;line-height:1.5">
<h2 style="color:#282828;margin:0 0 4px">{{ $lead->typeLabel() }} · {{ $lead->reference }}</h2>
<p style="color:#646464;margin:0 0 16px">{{ $lead->created_at->format('d M Y, h:i A') }}</p>
<table cellpadding="6" style="border-collapse:collapse">
    @foreach (['Name' => $lead->name, 'Company' => $lead->company, 'Phone' => $lead->phone, 'Email' => $lead->email, 'GSTIN' => $lead->gst_number, 'Location' => trim($lead->location().' '.$lead->pincode), 'Best time' => $lead->preferred_time] as $label => $value)
        @if ($value)<tr><td style="color:#646464">{{ $label }}</td><td><strong>{{ $value }}</strong></td></tr>@endif
    @endforeach
</table>
@if ($lead->items->isNotEmpty())
    <h3 style="color:#282828">Products</h3>
    <ul>@foreach ($lead->items as $item)<li>{{ $item->product_name }}@if ($item->pack) — {{ $item->pack }}@endif × {{ $item->quantity }}@if ($item->notes) ({{ $item->notes }})@endif</li>@endforeach</ul>
@endif
@if ($lead->message)
    <h3 style="color:#282828">Message</h3>
    <p style="white-space:pre-line">{{ $lead->message }}</p>
@endif
<p><a href="{{ route('admin.leads.show', $lead) }}" style="background:#282828;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none">Open in admin</a></p>
</body></html>
