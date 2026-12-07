{{-- Create a tracked link. Optional: $customer, $lead. Needs $linkTargets. --}}
@if (in_array(auth()->user()->role, ['admin', 'sales'], true))
    <form method="post" action="{{ route('admin.links.store') }}" class="form link-form">
        @csrf
        @isset($customer)<input type="hidden" name="customer_id" value="{{ $customer->id }}">@endisset
        @isset($lead)<input type="hidden" name="lead_id" value="{{ $lead->id }}">@endisset
        <div class="field">
            <label for="lf-target">Link to</label>
            <select id="lf-target" name="target" required>
                @php($preset = isset($lead) && $lead->items->first()?->product_id ? 'product:'.$lead->items->first()->product_id : '')
                <option value="">Choose a product or page…</option>
                @foreach ($linkTargets as $group => $options)
                    <optgroup label="{{ $group }}">
                        @foreach ($options as $value => $label)<option value="{{ $value }}" @selected($preset === $value)>{{ $label }}</option>@endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="lf-channel">Send by</label>
                <select id="lf-channel" name="channel">
                    @foreach (\App\Models\TrackedLink::CHANNELS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="lf-days">Expires after (days)</label>
                <input id="lf-days" type="number" name="expires_days" min="0" max="3650" value="{{ $settings->get('link_expiry_days', 30) }}">
            </div>
        </div>
        @unless (isset($customer) || isset($lead))
            <div class="field">
                <label for="lf-label">Campaign name <small>(e.g. "WhatsApp status — Kharif offer")</small></label>
                <input id="lf-label" name="label" maxlength="190">
            </div>
        @endunless
        <div class="field">
            <label for="lf-note">Note for the team <small>(optional)</small></label>
            <input id="lf-note" name="note" maxlength="190" placeholder="e.g. Sent after call about 5 kg packs">
        </div>
        <button class="btn btn--primary btn--block" type="submit"><x-icon name="link" :size="16" /> Create link</button>
    </form>
@endif
