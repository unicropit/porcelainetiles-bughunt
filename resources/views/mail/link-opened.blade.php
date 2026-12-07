<!doctype html>
<html><body style="font-family:Arial,sans-serif;color:#222222;line-height:1.5">
<h2 style="color:#282828;margin:0 0 8px">{{ $link->customer?->name ?? 'A visitor' }} just opened your link</h2>
<p><strong>{{ $link->label }}</strong> · sent by {{ $link->channelLabel() }} {{ $link->created_at->diffForHumans() }}</p>
<p>They're on the website right now — a good moment to follow up.</p>
@if ($link->customer)
    <p><a href="{{ route('admin.customers.show', $link->customer) }}" style="background:#282828;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none">Open customer journey</a></p>
@endif
</body></html>
