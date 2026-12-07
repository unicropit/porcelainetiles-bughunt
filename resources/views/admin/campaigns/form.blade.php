@extends('layouts.admin')

@section('title', $campaign->exists ? 'Edit campaign' : 'New campaign')

@section('content')
    <p class="back"><a href="{{ route('admin.campaigns.index') }}">← All campaigns</a></p>

    <form method="post" action="{{ $campaign->exists ? route('admin.campaigns.update', $campaign) : route('admin.campaigns.store') }}" class="card form">
        @csrf
        @if ($campaign->exists) @method('put') @endif

        <div class="grid-2">
            <div class="field">
                <label for="name">Campaign name <small>(team only)</small></label>
                <input id="name" name="name" value="{{ old('name', $campaign->name) }}" required maxlength="120" placeholder="Diwali offer – Gujarat dealers">
            </div>
            <div class="field">
                <label for="priority">Priority <small>(higher wins when several match)</small></label>
                <input id="priority" type="number" name="priority" value="{{ old('priority', $campaign->priority) }}" min="0" max="1000" required>
            </div>
        </div>

        <fieldset class="fieldset">
            <legend>Where</legend>
            <div class="grid-2">
                <div class="field">
                    <label for="states">States <small>(none = all)</small></label>
                    <select id="states" name="states[]" multiple size="6">
                        @foreach ($states as $state)<option value="{{ $state }}" @selected(in_array($state, old('states', (array) $campaign->states), true))>{{ $state }}</option>@endforeach
                    </select>
                    <small class="field__hint">Hold Ctrl / ⌘ to pick several. Location comes from the visitor's IP (Settings → Location).</small>
                </div>
                <div>
                    <div class="field">
                        <label for="cities_text">Cities <small>(comma separated, none = all)</small></label>
                        <input id="cities_text" name="cities_text" value="{{ old('cities_text', implode(', ', (array) $campaign->cities)) }}" placeholder="Ahmedabad, Surat, Rajkot">
                    </div>
                    <div class="field">
                        <label for="countries_text">Countries <small>(2-letter codes, none = all)</small></label>
                        <input id="countries_text" name="countries_text" value="{{ old('countries_text', implode(', ', (array) $campaign->countries)) }}" placeholder="IN">
                    </div>
                </div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend>Who</legend>
            <div class="checks">
                @foreach (\App\Models\Campaign::AUDIENCES as $key => $label)
                    <label class="check"><input type="checkbox" name="audience[]" value="{{ $key }}" @checked(in_array($key, old('audience', (array) $campaign->audience), true))> {{ $label }}</label>
                @endforeach
            </div>
            <small class="field__hint">None ticked = everyone.</small>
        </fieldset>

        <fieldset class="fieldset">
            <legend>When</legend>
            <div class="grid-2">
                <div class="field"><label for="starts_at">Starts</label><input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', $campaign->starts_at?->format('Y-m-d\TH:i')) }}"></div>
                <div class="field"><label for="ends_at">Ends</label><input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', $campaign->ends_at?->format('Y-m-d\TH:i')) }}"></div>
            </div>
            <div class="checks">
                @foreach (\App\Models\Campaign::DAYS as $num => $day)
                    <label class="check"><input type="checkbox" name="days[]" value="{{ $num }}" @checked(in_array($num, array_map('intval', old('days', (array) $campaign->days)), true))> {{ $day }}</label>
                @endforeach
            </div>
            <div class="grid-2">
                <div class="field"><label for="time_from">Daily from</label><input id="time_from" type="time" name="time_from" value="{{ old('time_from', $campaign->time_from) }}"></div>
                <div class="field"><label for="time_to">Daily until</label><input id="time_to" type="time" name="time_to" value="{{ old('time_to', $campaign->time_to) }}"></div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend>What they see</legend>
            <div class="grid-2">
                <div class="field"><label for="offer_text">Offer line <small>(shown above recommended products)</small></label><input id="offer_text" name="offer_text" value="{{ old('offer_text', $campaign->offer_text) }}" maxlength="160" placeholder="Festive dealer prices till 15 Nov"></div>
                <div class="field"><label for="lead_banner_text">Top lead-banner text <small>(optional)</small></label><input id="lead_banner_text" name="lead_banner_text" value="{{ old('lead_banner_text', $campaign->lead_banner_text) }}" maxlength="160"></div>
            </div>
            <div class="field">
                <label for="recommended_product_ids">Recommended products <small>(up to 4, shown first)</small></label>
                <select id="recommended_product_ids" name="recommended_product_ids[]" multiple size="6">
                    @foreach ($products as $p)<option value="{{ $p->id }}" @selected(in_array($p->id, array_map('intval', old('recommended_product_ids', (array) $campaign->recommended_product_ids)), true))>{{ $p->name }}</option>@endforeach
                </select>
            </div>
        </fieldset>

        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $campaign->is_active))> Campaign is on</label>

        <div class="form__actions">
            <button class="btn btn--primary" type="submit">{{ $campaign->exists ? 'Save campaign' : 'Create campaign' }}</button>
        </div>
    </form>

    @if ($campaign->exists)
        <section class="card card--flush">
            <div class="card__head card__head--pad"><h3>Banners in this campaign</h3><a href="{{ route('admin.banners.create', ['campaign' => $campaign->id]) }}" class="btn btn--outline btn--sm"><x-icon name="plus" :size="14" /> Add banner</a></div>
            @include('admin.banners.table', ['banners' => $campaign->banners])
        </section>

        <form method="post" action="{{ route('admin.campaigns.destroy', $campaign) }}" onsubmit="return confirm('Delete this campaign and its banners?')" class="danger-zone">
            @csrf @method('delete')
            <button class="btn btn--danger btn--sm" type="submit">Delete campaign</button>
        </form>
    @endif
@endsection
