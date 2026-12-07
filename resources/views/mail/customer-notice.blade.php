<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;color:#111;max-width:560px">
<h2 style="color:#111;margin:0 0 10px;font-size:20px">{{ $heading }}</h2>
@foreach ($lines as $line)
<p style="margin:0 0 12px">{!! nl2br(e($line)) !!}</p>
@endforeach
@if ($buttonUrl)
<p style="margin:18px 0"><a href="{{ $buttonUrl }}" style="background:#111;color:#fff;padding:11px 18px;border-radius:8px;text-decoration:none;font-weight:bold">{{ $buttonText ?? 'Open' }}</a></p>
@endif
<p style="color:#666;font-size:12px;margin-top:24px">{{ $settings->get('site_name') }}@if ($settings->get('phone_primary')) · {{ $settings->get('phone_primary') }}@endif</p>
@if ($unsubscribeUrl)
<p style="color:#999;font-size:11px">Don't want these emails? <a href="{{ $unsubscribeUrl }}" style="color:#999">Unsubscribe</a></p>
@endif
</div>
