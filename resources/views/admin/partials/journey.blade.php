{{-- Visit-by-visit timeline. Expects $visits (with events). --}}
@php
    $icons = ['page_view' => 'file', 'product_view' => 'bag', 'category_view' => 'grid', 'search' => 'search', 'add_to_cart' => 'cart', 'inquiry_open' => 'quote', 'inquiry_step' => 'edit', 'inquiry_click' => 'quote', 'callback_open' => 'phone', 'business_open' => 'users', 'banner_click' => 'link', 'price_click' => 'quote', 'image_click' => 'search', 'calculator_use' => 'grid', 'campaign_view' => 'bag', 'whatsapp_click' => 'whatsapp', 'call_click' => 'phone', 'email_click' => 'mail', 'quote_click' => 'quote', 'document_download' => 'file', 'lead' => 'check', 'link_open' => 'link', 'form_start' => 'edit', 'quote_view' => 'quote'];
@endphp
@if ($visits->isEmpty())
    <p class="muted">No website activity recorded{{ isset($emptyNote) ? ' — '.$emptyNote : '' }}.</p>
@else
    <ol class="journey">
        @foreach ($visits as $visit)
            <li class="journey__visit">
                <div class="journey__head">
                    <strong>{{ $visit->started_at->format('D d M Y, h:i A') }}</strong>
                    <span class="muted">· {{ $visit->started_at->diffForHumans() }}</span>
                    <span class="journey__tags">
                        <span class="pill">{{ $visit->utm_campaign ? $visit->source.' / '.$visit->utm_campaign : ucfirst($visit->source ?? 'direct') }}</span>
                        <span class="pill">{{ ucfirst($visit->device ?? '—') }} · {{ $visit->browser }} · {{ $visit->os }}</span>
                        <span class="pill">{{ $visit->pageviews }} {{ \Illuminate\Support\Str::plural('page', $visit->pageviews) }} · {{ \App\Support\Journey::duration($visit->durationSeconds() + (int) $visit->events->last()?->duration) }}</span>
                    </span>
                </div>
                <ul class="journey__events">
                    @foreach ($visit->events as $event)
                        <li class="journey__event journey__event--{{ $event->type }}">
                            <span class="journey__time">{{ $event->created_at->format('h:i A') }}</span>
                            <span class="journey__icon"><x-icon :name="$icons[$event->type] ?? 'file'" :size="14" /></span>
                            <span class="journey__text">
                                @switch($event->type)
                                    @case('product_view')
                                        Viewed <strong>{{ $event->product?->name ?? 'a product' }}</strong>
                                        @break
                                    @case('category_view')
                                        Browsed <strong>{{ $event->category?->name ?? 'a category' }}</strong>
                                        @break
                                    @case('search')
                                        Searched “<strong>{{ $event->value }}</strong>”
                                        @break
                                    @case('add_to_cart')
                                        Added <strong>{{ $event->product?->name }}</strong> to enquiry cart @if ($event->value)<span class="muted">({{ $event->value }})</span>@endif
                                        @break
                                    @case('inquiry_open')
                                        Opened an inquiry for <strong>{{ $event->product?->name ?? $event->category?->name ?? 'a requirement' }}</strong>
                                        @break
                                    @case('inquiry_step')
                                        Answered inquiry questions <span class="muted">({{ $event->value }})</span>
                                        @break
                                    @case('lead')
                                        <strong class="journey__lead">Submitted enquiry</strong>
                                        @if ($event->lead)<a href="{{ route('admin.leads.show', $event->lead) }}" class="ref">{{ $event->lead->reference }}</a>@endif
                                        @break
                                    @case('form_start')
                                        Started filling the <strong>{{ $event->value ?: 'enquiry' }}</strong> form
                                        @break
                                    @case('link_open')
                                        <strong class="journey__link">Opened tracked link</strong>
                                        @if ($event->trackedLink)
                                            <a href="{{ route('admin.links.show', $event->trackedLink) }}" class="link">{{ $event->trackedLink->label }}</a>
                                            <span class="muted">({{ $event->trackedLink->channelLabel() }}@if ($event->trackedLink->creator), sent by {{ $event->trackedLink->creator->name }}@endif)</span>
                                        @endif
                                        @break
                                    @case('whatsapp_click')
                                    @case('call_click')
                                    @case('email_click')
                                    @case('quote_click')
                                    @case('document_download')
                                    @case('inquiry_click')
                                    @case('callback_open')
                                    @case('business_open')
                                    @case('banner_click')
                                    @case('price_click')
                                    @case('image_click')
                                    @case('calculator_use')
                                        {{ $event->label() }}@if ($event->product) on <strong>{{ $event->product->name }}</strong>@endif
                                        @break
                                    @default
                                        @php($page = strtok((string) $event->path, '?'))
                                        Viewed <strong>{{ ['/' => 'Home page', '/products' => 'All products', '/contact' => 'Contact page', '/about' => 'About page', '/enquiry-cart' => 'Enquiry cart', '/thank-you' => 'Thank-you page'][$page] ?? $page }}</strong>
                                @endswitch
                                @if ($event->duration)<span class="journey__meta">{{ \App\Support\Journey::duration($event->duration) }}@if ($event->scroll) · {{ $event->scroll }}% read @endif</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ul>
                @if ($visit->referrer || $visit->landing_url)
                    <p class="journey__source muted">
                        @if ($visit->referrer)Came from {{ \Illuminate\Support\Str::limit($visit->referrer, 80) }} · @endif
                        Landed on {{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::after($visit->landing_url, '://'), 80) }}
                    </p>
                @endif
            </li>
        @endforeach
    </ol>
@endif
