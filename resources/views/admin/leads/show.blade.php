@extends('layouts.admin')

@section('title', 'Lead '.$lead->reference)

@section('content')
    @if ($lead->status === 'spam')
        <div class="alert alert--warn" role="status" style="margin-bottom:16px">
            <strong>Filed as spam.</strong> {{ $lead->spam_reason ?: 'Failed the anti-bot checks.' }}
            If this is a real enquiry, change the status below and it becomes a normal lead.
        </div>
    @endif
    @php($canWork = in_array(auth()->user()->role, ['admin', 'sales'], true))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var s = document.getElementById('status'), box = document.querySelector('[data-lost-reason]');
            if (s && box) s.addEventListener('change', function () { box.hidden = s.value !== 'lost'; });
        });
    </script>
    <p class="back"><a href="{{ route('admin.leads.index') }}">← All leads</a></p>

    <div class="lead-head card">
        <div>
            <div class="lead-head__tags">
                <span class="pill pill--type-{{ $lead->type }}">{{ $lead->typeLabel() }}</span>
                <span class="pill pill--st-{{ $lead->status }}">{{ $lead->statusLabel() }}</span>
                <span class="muted">{{ $lead->reference }} · {{ $lead->created_at->format('d M Y, h:i A') }} ({{ $lead->created_at->diffForHumans() }})</span>
            </div>
            <h2 class="lead-head__name">{{ $lead->name }}@if ($lead->company) <span class="muted">· {{ $lead->company }}</span>@endif</h2>
        </div>
        <div class="lead-head__actions">
            @if ($lead->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $lead->phone) }}" class="btn btn--outline"><x-icon name="phone" :size="16" /> Call</a>@endif
            @if ($wa = $lead->whatsappUrl())<a href="{{ $wa }}?text={{ rawurlencode('Hello '.$lead->name.', thank you for your enquiry '.$lead->reference.' with '.$settings->get('site_name').'.') }}" target="_blank" rel="noopener" class="btn btn--wa"><x-icon name="whatsapp" :size="16" /> WhatsApp</a>@endif
            @if ($lead->email)<a href="mailto:{{ $lead->email }}?subject={{ rawurlencode('Your enquiry '.$lead->reference) }}" class="btn btn--outline"><x-icon name="mail" :size="16" /> Email</a>@endif
        </div>
    </div>

    <div class="lead-grid">
        <div class="lead-grid__main">
            @if ($lead->items->isNotEmpty())
                <section class="card card--flush">
                    <div class="card__head card__head--pad"><h3>Requested products</h3></div>
                    <table class="table">
                        <thead><tr><th>Product</th><th>Size</th><th>Requirement</th><th>Notes</th></tr></thead>
                        <tbody>
                            @foreach ($lead->items as $item)
                                <tr>
                                    <td data-label="Product">
                                        @if ($item->product)<a href="{{ $item->product->url() }}" target="_blank" rel="noopener" class="link">{{ $item->product_name }}</a>@else{{ $item->product_name }}@endif
                                    </td>
                                    <td data-label="Size">{{ $item->pack ?: '—' }}</td>
                                    <td data-label="Requirement"><strong>{{ $lead->details['answers']['Quantity'] ?? ($lead->steps_completed ? '—' : $item->quantity) }}</strong></td>
                                    <td data-label="Notes">{{ $item->notes ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            @if (! empty($lead->details['answers']) || $lead->business_type || $lead->steps_completed)
                <section class="card">
                    <div class="card__head"><h3>Inquiry answers</h3>@if ($lead->steps_completed)<span class="muted">{{ $lead->steps_completed }} of 4 steps answered</span>@endif</div>
                    <dl class="facts facts--wide">
                        @if ($lead->business_type)<dt>Business type</dt><dd>{{ \App\Http\Controllers\Site\LeadController::BUSINESS_TYPES[$lead->business_type] ?? ucfirst($lead->business_type) }}</dd>@endif
                        @foreach ((array) ($lead->details['answers'] ?? []) as $question => $answer)
                            <dt>{{ $question }}</dt><dd>{{ is_array($answer) ? implode(', ', $answer) : $answer }}</dd>
                        @endforeach
                        @if (! empty($lead->details['source']))<dt>Asked from</dt><dd>{{ $lead->details['source'] }}</dd>@endif
                    </dl>
                </section>
            @endif

            @if ($lead->message)
                <section class="card">
                    <div class="card__head"><h3>Message</h3></div>
                    <p class="pre">{{ $lead->message }}</p>
                </section>
            @endif

            <section class="card">
                <div class="card__head">
                    <h3>Quotations</h3>
                    @if ($canWork)<a href="{{ route('admin.quotations.create', ['lead' => $lead->id]) }}" class="btn btn--primary btn--sm"><x-icon name="quote" :size="14" /> Create quotation</a>@endif
                </div>
                @if ($lead->quotations->isEmpty())
                    <p class="muted">No quotation yet. "Create quotation" fills in the requested products — add prices and send it as a tracked link.</p>
                @else
                    <ul class="link-list">
                        @foreach ($lead->quotations as $q)
                            <li><a href="{{ route('admin.quotations.show', $q) }}" class="ref">{{ $q->number }}</a> <strong>{{ \App\Support\Money::inr($q->total) }}</strong> <span class="pill pill--q-{{ $q->status }}">{{ $q->statusLabel() }}</span> <small class="muted">{{ $q->created_at->diffForHumans() }}@if ($q->views_count) · opened {{ $q->views_count }}×@endif</small></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card">
                <div class="card__head"><h3>Follow-ups</h3></div>
                @if ($canWork)
                    <form method="post" action="{{ route('admin.followups.store', $lead) }}" class="fu-form">
                        @csrf
                        <input type="date" name="due_date" value="{{ now()->addDay()->toDateString() }}" min="{{ today()->toDateString() }}" aria-label="Date" required>
                        <input type="time" name="due_time" value="10:00" aria-label="Time">
                        <select name="channel" aria-label="How">@foreach (\App\Models\FollowUp::CHANNELS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                        <select name="user_id" aria-label="Who">@foreach ($team as $member)<option value="{{ $member->id }}" @selected(($lead->assigned_to ?? auth()->id()) === $member->id)>{{ $member->name }}</option>@endforeach</select>
                        <input name="note" placeholder="What to discuss" maxlength="255" aria-label="Note">
                        <button class="btn btn--outline btn--sm" type="submit"><x-icon name="clock" :size="14" /> Schedule</button>
                    </form>
                @endif
                @include('admin.followups.list', ['items' => $lead->followUps->whereNull('done_at')])
                @foreach ($lead->followUps->whereNotNull('done_at') as $f)
                    <p class="muted fu-past">✓ {{ $f->channelLabel() }} {{ $f->done_at->format('d M') }}@if ($f->outcome) — {{ $f->outcome }}@endif</p>
                @endforeach
            </section>

            <section class="card">
                <div class="card__head"><h3>What they did before enquiring</h3>@if ($lead->customer)<a href="{{ route('admin.customers.show', $lead->customer) }}" class="link">Full journey →</a>@endif</div>
                @if ($journeyStats['visits'])
                    <p class="muted journey-sub">{{ $journeyStats['visits'] }} {{ \Illuminate\Support\Str::plural('visit', $journeyStats['visits']) }} · {{ $journeyStats['pageviews'] }} pages · {{ \App\Support\Journey::duration($journeyStats['seconds']) }} on site · first seen {{ $journeyStats['first_seen']?->diffForHumans() }}</p>
                @endif
                @include('admin.partials.journey', ['visits' => $journey, 'emptyNote' => 'the enquiry came from a browser without tracking'])
            </section>

            <section class="card" id="conversation">
                <div class="card__head"><h3>Conversation with the customer</h3><span class="muted">shown in their dashboard</span></div>
                <ul class="thread">
                    @forelse ($lead->messages as $message)
                        <li class="thread__msg {{ $message->fromStaff() ? 'thread__msg--staff' : '' }}">
                            <p class="pre">{{ $message->body }}</p>
                            <small class="muted">{{ $message->fromStaff() ? ($message->user?->name ?? 'Team') : ($lead->customer?->displayName() ?? 'Customer') }} · {{ $message->created_at->format('d M Y, h:i A') }}</small>
                        </li>
                    @empty
                        <li class="muted">No messages yet. Your reply appears in the customer's dashboard and is emailed to them{{ $settings->get('wa_api_enabled') === '1' ? ' and sent on WhatsApp' : '' }}.</li>
                    @endforelse
                </ul>
                @if ($canWork && $lead->customer)
                    <form method="post" action="{{ route('admin.leads.reply', $lead) }}" class="note-form">
                        @csrf
                        <textarea name="body" rows="3" placeholder="Hi, thanks for your inquiry. The ex-factory price for…" required maxlength="5000"></textarea>
                        <button class="btn btn--primary btn--sm" type="submit">Send reply</button>
                    </form>
                @endif
            </section>

            <section class="card">
                <div class="card__head"><h3>Notes &amp; follow-ups</h3><span class="muted">team only</span></div>
                @if ($canWork)
                    <form method="post" action="{{ route('admin.leads.note', $lead) }}" class="note-form">
                        @csrf
                        <textarea name="body" rows="2" placeholder="Called, sent quotation, follow up on Monday…" required></textarea>
                        <button class="btn btn--primary btn--sm" type="submit">Add note</button>
                    </form>
                @endif
                <ul class="notes">
                    @forelse ($lead->notes as $note)
                        <li><p class="pre">{{ $note->body }}</p><small class="muted">{{ $note->user?->name ?? 'Deleted user' }} · {{ $note->created_at->format('d M Y, h:i A') }}</small></li>
                    @empty
                        <li class="muted">No notes yet.</li>
                    @endforelse
                </ul>
            </section>

            @if ($otherLeads->isNotEmpty())
                <section class="card card--flush">
                    <div class="card__head card__head--pad"><h3>Earlier enquiries from this customer</h3></div>
                    <table class="table">
                        <tbody>
                            @foreach ($otherLeads as $other)
                                <tr>
                                    <td><a href="{{ route('admin.leads.show', $other) }}" class="ref">{{ $other->reference }}</a></td>
                                    <td>{{ $other->typeLabel() }}</td>
                                    <td>{{ $other->items_count }} {{ \Illuminate\Support\Str::plural('product', $other->items_count) }}</td>
                                    <td><span class="pill pill--st-{{ $other->status }}">{{ $other->statusLabel() }}</span></td>
                                    <td>{{ $other->created_at->format('d M Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
        </div>

        <aside class="lead-grid__side">
            @if ($canWork)
                <form method="post" action="{{ route('admin.leads.update', $lead) }}" class="card form">
                    @csrf @method('put')
                    <h3 class="card__title">Pipeline</h3>
                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            @foreach (\App\Models\Lead::STATUSES as $key => $label)<option value="{{ $key }}" @selected($lead->status === $key)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="assigned_to">Assigned to</label>
                        <select id="assigned_to" name="assigned_to">
                            <option value="">Nobody</option>
                            @foreach ($team as $member)<option value="{{ $member->id }}" @selected($lead->assigned_to === $member->id)>{{ $member->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field" data-lost-reason @unless ($lead->status === 'lost') hidden @endunless>
                        <label for="lost_reason">Why was it lost?</label>
                        <input id="lost_reason" name="lost_reason" value="{{ $lead->lost_reason }}" list="lost-reasons" maxlength="255">
                        <datalist id="lost-reasons"><option value="Price too high"><option value="Bought from competitor"><option value="No response"><option value="Product not available"><option value="Not a real buyer"></datalist>
                    </div>
                    <button class="btn btn--primary btn--block" type="submit">Save</button>
                    @if ($lead->contacted_at)<p class="field__hint">First handled {{ $lead->contacted_at->diffForHumans() }}.</p>@endif
                </form>
            @endif

            @if ($lead->customer)
                <section class="card">
                    <h3 class="card__title">Send a tracked link</h3>
                    @include('admin.partials.link-form', ['lead' => $lead, 'customer' => $lead->customer])
                    @if ($links->isNotEmpty())
                        <h4 class="card__subtitle">Links sent</h4>
                        @include('admin.partials.link-list', ['links' => $links])
                    @endif
                </section>
            @endif

            <section class="card">
                <h3 class="card__title">Contact details</h3>
                @if ($lead->customer)
                    <p class="score-line"><span class="temp temp--{{ $lead->customer->temperature() }}">{{ $lead->customer->score }}</span> {{ ucfirst($lead->customer->temperature()) }} lead score</p>
                @endif
                <dl class="facts">
                    @foreach (['Phone' => $lead->phone, 'Email' => $lead->email, 'Company' => $lead->company, 'GSTIN' => $lead->gst_number, 'City' => $lead->city, 'State' => $lead->state, 'Pincode' => $lead->pincode, 'Best time' => $lead->preferred_time] as $label => $value)
                        @if ($value)<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endif
                    @endforeach
                </dl>
                @if ($lead->customer)
                    <a href="{{ route('admin.customers.show', $lead->customer) }}" class="btn btn--outline btn--sm btn--block">Customer profile ({{ $lead->customer->leads_count }} {{ \Illuminate\Support\Str::plural('enquiry', $lead->customer->leads_count) }})</a>
                @endif
            </section>

            @if ($engagement->isNotEmpty())
                <section class="card">
                    <h3 class="card__title">Products they engaged with</h3>
                    @include('admin.partials.interests', ['interests' => $engagement])
                </section>
            @endif

            <section class="card">
                <h3 class="card__title">Source</h3>
                <dl class="facts facts--small">
                    @if ($lead->page_url)<dt>Submitted on</dt><dd><a href="{{ $lead->page_url }}" target="_blank" rel="noopener noreferrer" class="link break">{{ \Illuminate\Support\Str::after($lead->page_url, '://') }}</a></dd>@endif
                    @if ($lead->referrer)<dt>First came from</dt><dd class="break">{{ $lead->referrer }}</dd>@endif
                    @if ($lead->user_agent)<dt>Device</dt><dd class="break">{{ \Illuminate\Support\Str::limit($lead->user_agent, 90) }}</dd>@endif
                </dl>
                @if ($lead->visitor)
                    <dl class="facts facts--small">
                        <dt>First visit from</dt><dd>{{ ucfirst($lead->visitor->first_source ?? 'direct') }}</dd>
                        <dt>Landing page</dt><dd class="break">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::after((string) $lead->visitor->first_landing, '://'), 70) }}</dd>
                    </dl>
                @endif
            </section>

            @if (auth()->user()->isAdmin())
                <form method="post" action="{{ route('admin.leads.destroy', $lead) }}" data-confirm="Delete lead {{ $lead->reference }}?" class="danger-zone">
                    @csrf @method('delete')
                    <button class="btn btn--danger btn--sm" type="submit"><x-icon name="trash" :size="14" /> Delete lead</button>
                </form>
            @endif
        </aside>
    </div>
@endsection
