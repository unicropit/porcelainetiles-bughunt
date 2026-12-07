<!doctype html>
<html><body style="font-family:Arial,sans-serif;color:#222222;line-height:1.5">
<h2 style="color:#282828;margin:0 0 10px">Hello {{ $user->name }}, these follow-ups are due</h2>
<table cellpadding="8" style="border-collapse:collapse;width:100%;max-width:640px">
    @foreach ($followUps as $f)
        <tr style="border-bottom:1px solid #dddddd">
            <td style="white-space:nowrap;color:{{ $f->isOverdue() ? '#b42318' : '#646464' }}">{{ $f->due_at->format('d M, h:i A') }}</td>
            <td><strong>{{ $f->lead?->name ?? $f->customer?->name }}</strong> · {{ $f->channelLabel() }}@if ($f->note)<br><span style="color:#646464">{{ $f->note }}</span>@endif</td>
            <td>@if ($f->lead)<a href="{{ route('admin.leads.show', $f->lead) }}">{{ $f->lead->reference }}</a>@endif</td>
        </tr>
    @endforeach
</table>
<p><a href="{{ route('admin.followups.index') }}" style="background:#282828;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none">Open follow-ups</a></p>
</body></html>
