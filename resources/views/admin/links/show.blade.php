@extends('layouts.admin')

@section('title', 'Tracked link')

@section('content')
    @php($share = $link->shareUrls($message))
    <p class="back"><a href="{{ $link->customer ? route('admin.customers.show', $link->customer) : route('admin.links.index') }}">← {{ $link->customer ? $link->customer->name : 'All links' }}</a></p>

    <div class="lead-grid">
        <div class="lead-grid__main">
            <section class="card send-card">
                <div class="lead-head__tags">
                    <span class="pill">{{ $link->channelLabel() }}</span>
                    @if ($link->isExpired())<span class="pill pill--off">Expired</span>@elseif ($link->expires_at)<span class="pill pill--ok">Active until {{ $link->expires_at->format('d M Y') }}</span>@else<span class="pill pill--ok">Never expires</span>@endif
                    @unless ($link->customer)<span class="pill pill--sales">Campaign link</span>@endunless
                </div>
                <h2 class="lead-head__name">{{ $link->label }}</h2>
                <p class="muted">{{ $link->customer ? 'Personal link for '.$link->customer->name : 'Campaign link — share it anywhere; visitors are tracked but not tied to one customer.' }}@if ($link->note) · {{ $link->note }}@endif</p>

                <div class="copy-row">
                    <input type="text" value="{{ $link->url() }}" readonly aria-label="Link" data-copy-source>
                    <button type="button" class="btn btn--outline" data-copy>Copy link</button>
                </div>

                <label class="field__hint" for="msg">Message</label>
                <textarea id="msg" rows="3" class="msg-box" readonly>{{ $message }}</textarea>

                <div class="send-btns">
                    <a href="{{ $share['whatsapp'] }}" target="_blank" rel="noopener" class="btn btn--wa"><x-icon name="whatsapp" :size="16" /> Send on WhatsApp</a>
                    <a href="{{ $share['sms'] }}" class="btn btn--outline"><x-icon name="phone" :size="16" /> Send SMS</a>
                    <a href="{{ $share['email'] }}" class="btn btn--outline"><x-icon name="mail" :size="16" /> Send email</a>
                </div>
                @if ($link->customer && ! $link->customer->phone_key)<p class="field__hint">No phone number on file — WhatsApp and SMS will ask you to pick the contact.</p>@endif
            </section>

            <section class="card card--flush">
                <div class="card__head card__head--pad"><h3>Opens</h3><span class="muted">{{ $link->opens_count }} total</span></div>
                <table class="table">
                    <tbody>
                        @forelse ($link->opens as $open)
                            <tr>
                                <td data-label="When">{{ $open->opened_at->format('d M Y, h:i A') }} <small class="muted">({{ $open->opened_at->diffForHumans() }})</small></td>
                                <td data-label="Device">{{ ucfirst($open->device ?? '—') }} · {{ $open->browser }} · {{ $open->os }}</td>
                                <td data-label="">
                                    @if ($open->expired)<span class="pill pill--off">After expiry</span>@elseif ($open->new_device)<span class="pill pill--sales">New device</span>@endif
                                    @if ($open->visitor)<a href="{{ route('admin.visitors.show', $open->visitor) }}" class="link">Journey</a>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty-row">Not opened yet. You'll get an email the first time it's opened.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>

        <aside class="lead-grid__side">
            <section class="card">
                <h3 class="card__title">Details</h3>
                <dl class="facts">
                    <dt>Opens to</dt><dd><a href="{{ url($link->target_path) }}" target="_blank" rel="noopener" class="link">{{ $link->target_path }}</a></dd>
                    <dt>Created</dt><dd>{{ $link->created_at->format('d M Y') }} by {{ $link->creator?->name ?? '—' }}</dd>
                    @if ($link->lead)<dt>For lead</dt><dd><a href="{{ route('admin.leads.show', $link->lead) }}" class="ref">{{ $link->lead->reference }}</a></dd>@endif
                    <dt>First opened</dt><dd>{{ $link->first_opened_at?->diffForHumans() ?? '—' }}</dd>
                </dl>
            </section>
            @if (! $link->isExpired() && in_array(auth()->user()->role, ['admin', 'sales'], true))
                <form method="post" action="{{ route('admin.links.expire', $link) }}" data-confirm="Switch this link off?" class="danger-zone">
                    @csrf
                    <button class="btn btn--danger btn--sm" type="submit">Switch link off</button>
                </form>
            @endif
        </aside>
    </div>

    <script>
        document.querySelector('[data-copy]')?.addEventListener('click', function (e) {
            var input = document.querySelector('[data-copy-source]');
            input.select();
            (navigator.clipboard ? navigator.clipboard.writeText(input.value) : Promise.reject()).catch(function () { document.execCommand('copy'); });
            e.target.textContent = 'Copied ✓';
        });
    </script>
@endsection
